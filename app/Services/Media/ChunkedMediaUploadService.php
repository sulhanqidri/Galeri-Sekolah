<?php

namespace App\Services\Media;

use App\Jobs\Media\ProcessMedia;
use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Models\MediaUploadReservation;
use App\Models\MediaUploadSession;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class ChunkedMediaUploadService
{
    private const CHUNK_SIZE_BYTES = 4 * 1024 * 1024;

    private const SESSION_TTL_HOURS = 24;

    private const MIME_TYPES = [
        'image/jpeg' => ['type' => 'image', 'extension' => 'jpg'],
        'image/png' => ['type' => 'image', 'extension' => 'png'],
        'image/webp' => ['type' => 'image', 'extension' => 'webp'],
        'video/mp4' => ['type' => 'video', 'extension' => 'mp4'],
        'video/quicktime' => ['type' => 'video', 'extension' => 'mov'],
        'video/webm' => ['type' => 'video', 'extension' => 'webm'],
    ];

    public function __construct(
        private readonly MediaStorageQuotaService $quotas,
        private readonly MediaUploadService $uploads
    ) {}

    public function create(
        User $actor,
        Event $event,
        Album $album,
        string $filename,
        string $mime,
        int $size,
        string $idempotencyKey
    ): MediaUploadSession {
        abort_unless((int) $album->event_id === (int) $event->getKey(), 404);

        $definition = self::MIME_TYPES[$mime] ?? null;

        if ($definition === null) {
            throw ValidationException::withMessages([
                'file' => 'Format file belum didukung.',
            ]);
        }

        $maximum = $definition['type'] === 'image'
            ? (int) config('media.max_image_bytes')
            : (int) config('media.max_video_bytes');

        if ($size <= 0 || $size > $maximum) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran file melebihi batas yang diizinkan.',
            ]);
        }

        if (! Str::isUuid($idempotencyKey)) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'Kunci upload tidak valid.',
            ]);
        }

        $filename = trim(str_replace(["\\", "/"], '', $filename));

        if ($filename === '' || mb_strlen($filename) > 255) {
            throw ValidationException::withMessages([
                'filename' => 'Nama file tidak valid.',
            ]);
        }

        $existing = MediaUploadSession::query()
            ->where('uploaded_by_user_id', $actor->getKey())
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existing !== null) {
            if (
                (int) $existing->event_id !== (int) $event->getKey()
                || (int) $existing->album_id !== (int) $album->getKey()
                || $existing->original_filename !== $filename
                || $existing->client_mime_type !== $mime
                || (int) $existing->expected_size_bytes !== $size
            ) {
                throw ValidationException::withMessages([
                    'upload' => 'Kunci upload sudah terpakai untuk file yang berbeda. Pilih ulang file untuk membuat sesi baru.',
                ]);
            }

            return $existing;
        }

        $activeCount = MediaUploadSession::query()
            ->where('uploaded_by_user_id', $actor->getKey())
            ->whereIn('status', ['uploading', 'finalizing'])
            ->where('expires_at', '>', now())
            ->count();

        if ($activeCount >= 3) {
            throw ValidationException::withMessages([
                'upload' => 'Maksimal tiga sesi upload dapat aktif bersamaan. Selesaikan atau lanjutkan upload sebelumnya terlebih dahulu.',
            ]);
        }

        $originalPath = sprintf(
            'media/originals/%s/%s.%s',
            now()->format('Y/m'),
            (string) Str::ulid(),
            $definition['extension']
        );

        $reservation = $this->quotas->reserve(
            actor: $actor,
            album: $album,
            mediaType: $definition['type'],
            originalBytes: $size,
            idempotencyKey: $idempotencyKey,
            originalPath: $originalPath
        );

        try {
            return DB::transaction(function () use (
                $actor,
                $event,
                $album,
                $reservation,
                $idempotencyKey,
                $filename,
                $mime,
                $size
            ): MediaUploadSession {
                $session = MediaUploadSession::query()->create([
                    'uploaded_by_user_id' => $actor->getKey(),
                    'event_id' => $event->getKey(),
                    'album_id' => $album->getKey(),
                    'reservation_id' => $reservation->getKey(),
                    'idempotency_key' => $idempotencyKey,
                    'original_filename' => $filename,
                    'client_mime_type' => $mime,
                    'expected_size_bytes' => $size,
                    'chunk_size_bytes' => self::CHUNK_SIZE_BYTES,
                    'total_chunks' => (int) ceil($size / self::CHUNK_SIZE_BYTES),
                    'received_chunks' => [],
                    'status' => 'uploading',
                    'expires_at' => now()->addHours(self::SESSION_TTL_HOURS),
                ]);

                // Keep the quota reservation alive for the full resumable-upload window.
                $reservation->expires_at = $session->expires_at;
                $reservation->save();

                return $session;
            }, 3);
        } catch (Throwable $exception) {
            $this->quotas->release($reservation, 'upload_session_create_failed');
            throw $exception;
        }
    }

    /**
     * Store an individual chunk idempotently.
     */
    public function storeChunk(
        User $actor,
        Event $event,
        Album $album,
        MediaUploadSession $session,
        int $index,
        string $contents
    ): array {
        $this->assertOwnership($actor, $event, $album, $session);

        if ($session->status !== 'uploading' || $session->expires_at?->isPast()) {
            throw ValidationException::withMessages([
                'upload' => 'Sesi upload sudah tidak aktif. Buat sesi upload baru.',
            ]);
        }

        if ($index < 0 || $index >= (int) $session->total_chunks) {
            throw ValidationException::withMessages([
                'chunk' => 'Nomor potongan upload tidak valid.',
            ]);
        }

        $expectedBytes = min(
            (int) $session->chunk_size_bytes,
            (int) $session->expected_size_bytes - ($index * (int) $session->chunk_size_bytes)
        );

        if (strlen($contents) !== $expectedBytes) {
            throw ValidationException::withMessages([
                'chunk' => 'Ukuran potongan upload tidak sesuai. Coba kirim ulang potongan ini.',
            ]);
        }

        $directory = $this->chunkDirectory($session);
        $path = $directory.'/chunk-'.str_pad((string) $index, 6, '0', STR_PAD_LEFT).'.part';
        $disk = Storage::disk('local');
        $disk->makeDirectory($directory);

        // Write to a unique temporary name before replacing the acknowledged chunk.
        // This keeps disk I/O outside the session-row lock so two chunks can upload
        // concurrently without serializing their full network transfer.
        if (! ($disk->exists($path) && (int) $disk->size($path) === strlen($contents))) {
            $temporaryPath = $directory.'/.chunk-'.$index.'-'.Str::random(16).'.tmp';

            try {
                if (! $disk->put($temporaryPath, $contents)) {
                    throw new RuntimeException('Potongan file tidak dapat disimpan.');
                }

                if (! $disk->move($temporaryPath, $path)) {
                    throw new RuntimeException('Potongan file tidak dapat dipasang pada sesi upload.');
                }
            } finally {
                if ($disk->exists($temporaryPath)) {
                    $disk->delete($temporaryPath);
                }
            }
        }

        return DB::transaction(function () use ($session, $index, $path, $disk): array {
            $locked = MediaUploadSession::query()
                ->whereKey($session->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'uploading' || $locked->expires_at?->isPast()) {
                throw ValidationException::withMessages([
                    'upload' => 'Sesi upload sudah tidak aktif.',
                ]);
            }

            if (! $disk->exists($path)) {
                throw new RuntimeException('Potongan upload belum tersimpan di server.');
            }

            $expectedBytes = min(
                (int) $locked->chunk_size_bytes,
                (int) $locked->expected_size_bytes - ($index * (int) $locked->chunk_size_bytes)
            );

            if ((int) $disk->size($path) !== $expectedBytes) {
                throw ValidationException::withMessages([
                    'chunk' => 'Ukuran potongan yang tersimpan tidak sesuai. Kirim ulang potongan ini.',
                ]);
            }

            $received = array_map('intval', $locked->received_chunks ?? []);
            if (! in_array($index, $received, true)) {
                $received[] = $index;
            }
            sort($received);

            $locked->fill([
                'received_chunks' => $received,
                'expires_at' => now()->addHours(self::SESSION_TTL_HOURS),
            ])->save();

            $this->extendReservation($locked);

            return $this->progressPayload($locked->fresh());
        }, 3);
    }

    public function status(
        User $actor,
        Event $event,
        Album $album,
        MediaUploadSession $session
    ): array {
        $this->assertOwnership($actor, $event, $album, $session);

        return $this->progressPayload($session->fresh());
    }

    public function complete(
        User $actor,
        Event $event,
        Album $album,
        MediaUploadSession $session
    ): Media {
        $this->assertOwnership($actor, $event, $album, $session);

        $locked = DB::transaction(function () use ($session): MediaUploadSession {
            $current = MediaUploadSession::query()
                ->whereKey($session->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($current->status === 'completed' && $current->media_id !== null) {
                return $current;
            }

            if ($current->status !== 'uploading') {
                if ($current->status === 'finalizing' && $current->updated_at?->lt(now()->subMinutes(15))) {
                    $current->status = 'uploading';
                } else {
                    throw ValidationException::withMessages([
                        'upload' => 'Sesi upload sedang diproses atau sudah tidak dapat diselesaikan.',
                    ]);
                }
            }

            $received = array_map('intval', $current->received_chunks ?? []);
            $expected = range(0, (int) $current->total_chunks - 1);
            sort($received);

            if ($received !== $expected) {
                throw ValidationException::withMessages([
                    'upload' => 'Masih ada potongan file yang belum terkirim. Lanjutkan upload terlebih dahulu.',
                ]);
            }

            $current->status = 'finalizing';
            $current->save();

            return $current;
        }, 3);

        if ($locked->status === 'completed' && $locked->media_id !== null) {
            return Media::query()->findOrFail($locked->media_id);
        }

        $disk = Storage::disk('local');
        $directory = $this->chunkDirectory($locked);
        $assembledPath = $directory.'/assembled.upload';

        try {
            $disk->makeDirectory($directory);

            if ($disk->exists($assembledPath)) {
                $disk->delete($assembledPath);
            }

            $outputPath = $disk->path($assembledPath);
            $output = fopen($outputPath, 'wb');

            if ($output === false) {
                throw new RuntimeException('File sementara tidak dapat dibuat.');
            }

            try {
                for ($index = 0; $index < (int) $locked->total_chunks; $index++) {
                    $chunkPath = $directory.'/chunk-'.str_pad((string) $index, 6, '0', STR_PAD_LEFT).'.part';

                    if (! $disk->exists($chunkPath)) {
                        throw new RuntimeException('Potongan upload hilang sebelum proses penggabungan.');
                    }

                    $input = fopen($disk->path($chunkPath), 'rb');
                    if ($input === false) {
                        throw new RuntimeException('Potongan upload tidak dapat dibaca.');
                    }

                    try {
                        if (stream_copy_to_stream($input, $output) === false) {
                            throw new RuntimeException('Potongan upload gagal digabungkan.');
                        }
                    } finally {
                        fclose($input);
                    }
                }
            } finally {
                fclose($output);
            }

            clearstatcache(true, $outputPath);
            if (
                ! is_file($outputPath)
                || (int) filesize($outputPath) !== (int) $locked->expected_size_bytes
            ) {
                throw new RuntimeException('Ukuran file hasil penggabungan tidak sesuai.');
            }

            $actualMime = (new \finfo(FILEINFO_MIME_TYPE))->file($outputPath);
            if ($actualMime !== $locked->client_mime_type) {
                throw ValidationException::withMessages([
                    'file' => 'Isi file tidak cocok dengan format yang dipilih.',
                ]);
            }

            $reservation = MediaUploadReservation::query()
                ->whereKey($locked->reservation_id)
                ->firstOrFail();

            $uploadedFile = new UploadedFile(
                $outputPath,
                $locked->original_filename,
                $locked->client_mime_type,
                null,
                true
            );

            $media = $this->uploads->store(
                actor: $actor,
                event: $event,
                album: $album,
                file: $uploadedFile,
                idempotencyKey: $locked->idempotency_key,
                existingReservation: $reservation
            );

            $locked->fill([
                'status' => 'completed',
                'media_id' => $media->getKey(),
                'completed_at' => now(),
                'expires_at' => now()->addDays(7),
            ])->save();

            $disk->deleteDirectory($directory);

            return $media;
        } catch (Throwable $exception) {
            $locked->refresh();

            // A request can fail after the media transaction committed (for
            // example, while returning the response or cleaning temp chunks).
            // Recover the already-created media instead of marking it failed
            // and allowing a duplicate upload on the next retry.
            if ($locked->status === 'completed' && $locked->media_id !== null) {
                $disk->deleteDirectory($directory);

                return Media::query()->findOrFail($locked->media_id);
            }

            $reservation = MediaUploadReservation::query()
                ->whereKey($locked->reservation_id)
                ->first();

            if (
                $reservation !== null
                && in_array($reservation->status, ['processing', 'committed'], true)
                && $reservation->media_id !== null
            ) {
                $existingMedia = Media::query()->find($reservation->media_id);

                if ($existingMedia !== null) {
                    $locked->fill([
                        'status' => 'completed',
                        'media_id' => $existingMedia->getKey(),
                        'completed_at' => now(),
                        'expires_at' => now()->addDays(7),
                    ])->save();

                    $disk->deleteDirectory($directory);

                    return $existingMedia;
                }
            }

            $locked->fill([
                'status' => 'failed',
                'expires_at' => now()->addDays(1),
            ])->save();

            $disk->deleteDirectory($directory);

            if (
                $reservation !== null
                && $reservation->status === 'reserved'
                && ! $disk->exists($reservation->original_path)
            ) {
                $this->quotas->release($reservation, 'chunked_upload_failed');
            }

            throw $exception;
        }
    }

    public function cleanupExpiredSessions(int $limit = 100): int
    {
        $disk = Storage::disk('local');
        $count = 0;

        $expired = MediaUploadSession::query()
            ->whereIn('status', ['uploading', 'failed'])
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit(max(1, $limit))
            ->get();

        foreach ($expired as $session) {
            $reservationId = DB::transaction(function () use ($session, $disk): ?int {
                $locked = MediaUploadSession::query()
                    ->whereKey($session->getKey())
                    ->lockForUpdate()
                    ->first();

                if (
                    $locked === null
                    || ! in_array($locked->status, ['uploading', 'failed'], true)
                    || $locked->expires_at?->isFuture()
                ) {
                    return null;
                }

                $disk->deleteDirectory($this->chunkDirectory($locked));

                $locked->status = 'expired';
                $locked->save();

                return (int) $locked->reservation_id;
            }, 3);

            // Release outside the session-row transaction to preserve the quota
            // service's lock order (quota row first, reservation row second).
            if ($reservationId !== null) {
                $reservation = MediaUploadReservation::query()->find($reservationId);

                if (
                    $reservation !== null
                    && $reservation->status === 'reserved'
                    && ! $disk->exists($reservation->original_path)
                ) {
                    $this->quotas->release($reservation, 'chunked_upload_expired');
                }

                $count++;
            }
        }

        $oldSessions = MediaUploadSession::query()
            ->whereIn('status', ['completed', 'failed', 'expired'])
            ->where('updated_at', '<=', now()->subDays(7))
            ->get();

        $removableIds = [];

        foreach ($oldSessions as $oldSession) {
            $directory = $this->chunkDirectory($oldSession);
            $disk->deleteDirectory($directory);

            if ($disk->allFiles($directory) === []) {
                $removableIds[] = $oldSession->getKey();
            }
        }

        if ($removableIds !== []) {
            MediaUploadSession::query()
                ->whereIn('id', $removableIds)
                ->delete();
        }

        return $count;
    }

    private function extendReservation(MediaUploadSession $session): void
    {
        $reservation = MediaUploadReservation::query()
            ->whereKey($session->reservation_id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($reservation->status !== 'reserved') {
            throw new RuntimeException('Upload quota reservation is no longer active.');
        }

        $reservation->expires_at = $session->expires_at;
        $reservation->save();
    }

    private function assertOwnership(
        User $actor,
        Event $event,
        Album $album,
        MediaUploadSession $session
    ): void {
        abort_unless(
            (int) $session->uploaded_by_user_id === (int) $actor->getKey()
            && (int) $session->event_id === (int) $event->getKey()
            && (int) $session->album_id === (int) $album->getKey()
            && (int) $album->event_id === (int) $event->getKey(),
            404
        );
    }

    private function chunkDirectory(MediaUploadSession $session): string
    {
        return 'media/upload-chunks/'.$session->public_id;
    }

    private function progressPayload(MediaUploadSession $session): array
    {
        $received = array_values(array_unique(array_map(
            'intval',
            $session->received_chunks ?? []
        )));
        sort($received);

        return [
            'upload_id' => $session->public_id,
            'filename' => $session->original_filename,
            'size_bytes' => (int) $session->expected_size_bytes,
            'chunk_size_bytes' => (int) $session->chunk_size_bytes,
            'total_chunks' => (int) $session->total_chunks,
            'received_chunks' => $received,
            'status' => $session->status,
            'media_id' => $session->media_id,
            'expires_at' => $session->expires_at?->toIso8601String(),
        ];
    }
}
