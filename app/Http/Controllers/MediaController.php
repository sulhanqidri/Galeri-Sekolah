<?php

namespace App\Http\Controllers;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Services\Media\MediaModerationService;
use App\Services\Media\MediaDeletionService;
use App\Services\Media\MediaUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class MediaController extends Controller
{
    private const MAX_BATCH_FILES = 10;

    private const MAX_BATCH_BYTES = 100 * 1024 * 1024;

    public function store(
        Request $request,
        Event $event,
        Album $album,
        MediaUploadService $uploads
    ): RedirectResponse {
        abort_unless((int) $album->event_id === (int) $event->getKey(), 404);
        Gate::authorize('view', $event);

        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:'.self::MAX_BATCH_FILES],
            'files.*' => ['required', 'file'],
            'idempotency_key' => ['required', 'uuid'],
        ], [
            'files.required' => 'Pilih minimal satu file untuk diunggah.',
            'files.min' => 'Pilih minimal satu file untuk diunggah.',
            'files.max' => 'Maksimal '.self::MAX_BATCH_FILES.' file dalam satu kali upload.',
            'files.*.file' => 'Salah satu file tidak valid atau gagal diunggah.',
        ]);

        $files = array_values($request->file('files', []));

        if ($files === [] || count($files) !== count($validated['files'])) {
            throw ValidationException::withMessages([
                'files' => 'Daftar file yang diterima server tidak lengkap. Silakan pilih ulang file.',
            ]);
        }

        $totalBytes = collect($files)->sum(
            static fn ($file): int => (int) $file->getSize()
        );

        if ($totalBytes > self::MAX_BATCH_BYTES) {
            throw ValidationException::withMessages([
                'files' => 'Total ukuran semua file maksimal 100 MiB dalam satu kali upload.',
            ]);
        }

        $batchId = $validated['idempotency_key'];
        $receivedCount = count($files);
        $uploadedCount = 0;
        $warnings = [];

        Log::info('Media upload batch received.', [
            'batch_id' => $batchId,
            'event_id' => $event->getKey(),
            'album_id' => $album->getKey(),
            'received_count' => $receivedCount,
            'total_bytes' => $totalBytes,
        ]);

        foreach ($files as $index => $file) {
            $fileNumber = $index + 1;
            $idempotencyKey = $validated['idempotency_key'].'-'.str_pad(
                (string) $fileNumber,
                2,
                '0',
                STR_PAD_LEFT
            );

            try {
                $media = $uploads->store(
                    actor: $request->user(),
                    event: $event,
                    album: $album,
                    file: $file,
                    idempotencyKey: $idempotencyKey
                );

                $uploadedCount++;

                Log::info('Media upload batch item accepted.', [
                    'batch_id' => $batchId,
                    'event_id' => $event->getKey(),
                    'album_id' => $album->getKey(),
                    'file_number' => $fileNumber,
                    'media_id' => $media->getKey(),
                    'size_bytes' => (int) $file->getSize(),
                ]);
            } catch (ValidationException $exception) {
                $messages = collect($exception->errors())
                    ->flatten()
                    ->unique()
                    ->implode(' ');

                $warnings[] = 'File #'.$fileNumber.': '.$messages;

                Log::notice('Media batch item was rejected by validation.', [
                    'batch_id' => $batchId,
                    'event_id' => $event->getKey(),
                    'album_id' => $album->getKey(),
                    'file_number' => $fileNumber,
                    'validation_errors' => $exception->errors(),
                ]);
            } catch (Throwable $exception) {
                $warnings[] = 'File #'.$fileNumber.': gagal diproses karena kesalahan server.';

                Log::error('Media batch item failed unexpectedly.', [
                    'batch_id' => $batchId,
                    'event_id' => $event->getKey(),
                    'album_id' => $album->getKey(),
                    'file_number' => $fileNumber,
                    'exception' => $exception,
                ]);
            }
        }

        if ($uploadedCount === 0) {
            throw ValidationException::withMessages([
                'files' => $warnings !== []
                    ? $warnings
                    : ['Tidak ada file yang berhasil diunggah.'],
            ]);
        }

        Log::info('Media upload batch completed.', [
            'batch_id' => $batchId,
            'event_id' => $event->getKey(),
            'album_id' => $album->getKey(),
            'received_count' => $receivedCount,
            'accepted_count' => $uploadedCount,
            'failed_count' => count($warnings),
        ]);

        $response = to_route('events.albums.show', [$event, $album])
            ->with(
                'status',
                $uploadedCount.' dari '.$receivedCount.' file berhasil diunggah dan masuk antrean pemrosesan.'
            );

        if ($warnings !== []) {
            $response->with('upload_warnings', $warnings);
        }

        return $response;
    }

    public function review(
        Request $request,
        Event $event,
        Album $album,
        Media $media,
        MediaModerationService $moderation
    ): RedirectResponse {
        abort_unless(
            (int) $album->event_id === (int) $event->getKey()
            && (int) $media->album_id === (int) $album->getKey(),
            404
        );

        Gate::authorize('view', $event);

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
        ]);

        $moderation->decide(
            $request->user(),
            $media,
            $validated['decision']
        );

        return to_route('events.albums.show', [$event, $album])
            ->with(
                'status',
                $validated['decision'] === 'approved'
                    ? 'Media disetujui dan dipublikasikan setelah pemrosesan selesai.'
                    : 'Media ditolak dan tidak akan ditampilkan pada galeri.'
            );
    }

    public function destroy(
        Request $request,
        Event $event,
        Album $album,
        Media $media,
        MediaDeletionService $deletions
    ): RedirectResponse {
        abort_unless(
            (int) $album->event_id === (int) $event->getKey()
            && (int) $media->album_id === (int) $album->getKey(),
            404
        );

        Gate::authorize('view', $event);

        $deletions->delete(
            actor: $request->user(),
            event: $event,
            album: $album,
            media: $media
        );

        return to_route('events.albums.show', [$event, $album])
            ->with('status', 'Media berhasil dihapus dan ruang penyimpanannya dikembalikan.');
    }

    public function file(
        Request $request,
        Event $event,
        Album $album,
        Media $media,
        string $variant
    ): BinaryFileResponse {
        abort_unless(
            (int) $album->event_id === (int) $event->getKey()
            && (int) $media->album_id === (int) $album->getKey(),
            404
        );

        Gate::authorize('view', $event);

        $viewer = $request->user();
        $canReviewAll = Gate::forUser($viewer)->allows('review', $media);

        abort_unless(
            $media->publication_status === 'published'
            || (int) $media->uploaded_by_user_id === (int) $viewer->getKey()
            || $canReviewAll,
            404
        );

        abort_unless($media->processing_status === 'ready', 404);

        $file = match ($variant) {
            'web' => [
                'disk' => $media->web_disk,
                'path' => $media->web_path,
                'mime' => $media->web_mime_type,
            ],
            'thumbnail' => [
                'disk' => $media->thumbnail_disk,
                'path' => $media->thumbnail_path,
                'mime' => 'image/webp',
            ],
            'poster' => [
                'disk' => $media->poster_disk,
                'path' => $media->poster_path,
                'mime' => 'image/jpeg',
            ],
            default => abort(404),
        };

        $diskName = $file['disk'];
        $path = $file['path'];
        $mime = $file['mime'];

        abort_unless(
            $diskName === 'local'
            && is_string($path)
            && is_string($mime)
            && str_starts_with(
                $path,
                'media/derived/'.$media->public_id.'/'
            )
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\'),
            404
        );

        $disk = Storage::disk('local');

        abort_unless($disk->exists($path), 404);

        return response()->file($disk->path($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
