<?php

namespace App\Services\Media;

use App\Models\Album;
use App\Models\Event;
use App\Models\EventMembership;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\MediaUploadReservation;
use App\Jobs\Media\ProcessMedia;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;
use Throwable;

final class MediaUploadService
{
    private const MIME_TYPES = [
        'image/jpeg' => ['type' => 'image', 'extension' => 'jpg'],
        'image/png' => ['type' => 'image', 'extension' => 'png'],
        'image/webp' => ['type' => 'image', 'extension' => 'webp'],
        'video/mp4' => ['type' => 'video', 'extension' => 'mp4'],
        'video/quicktime' => ['type' => 'video', 'extension' => 'mov'],
        'video/webm' => ['type' => 'video', 'extension' => 'webm'],
    ];

    public function __construct(
        private readonly MediaStorageQuotaService $quotas
    ) {}

    public function store(
        User $actor,
        Event $event,
        Album $album,
        UploadedFile $file,
        string $idempotencyKey,
        ?MediaUploadReservation $existingReservation = null
    ): Media {
        abort_unless($album->event_id === $event->getKey(), 404);

        Gate::forUser($actor)->authorize(
            'upload',
            [Media::class, $album, $event]
        );

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'file' => 'File upload tidak valid atau terputus.',
            ]);
        }

        $mime = $file->getMimeType();
        $definition = self::MIME_TYPES[$mime] ?? null;

        if ($definition === null) {
            throw ValidationException::withMessages([
                'file' => 'Format file belum didukung.',
            ]);
        }

        $mediaType = $definition['type'];
        $originalBytes = (int) $file->getSize();

        $maximum = $mediaType === 'image'
            ? (int) config('media.max_image_bytes')
            : (int) config('media.max_video_bytes');

        if ($originalBytes <= 0 || $originalBytes > $maximum) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran file melebihi batas yang diizinkan.',
            ]);
        }

        if ($existingReservation !== null) {
            if (
                $existingReservation->status !== 'reserved'
                || (int) $existingReservation->uploaded_by_user_id !== (int) $actor->getKey()
                || (int) $existingReservation->album_id !== (int) $album->getKey()
                || (int) $existingReservation->original_size_bytes !== $originalBytes
                || $existingReservation->idempotency_key !== $idempotencyKey
                || ! is_string($existingReservation->original_path)
                || ! str_ends_with(
                    $existingReservation->original_path,
                    '.'.$definition['extension']
                )
            ) {
                throw ValidationException::withMessages([
                    'file' => 'Reservasi upload tidak cocok dengan file yang diterima.',
                ]);
            }

            $originalPath = $existingReservation->original_path;
            $reservation = $existingReservation;
        } else {
            $originalPath = sprintf(
                'media/originals/%s/%s.%s',
                now()->format('Y/m'),
                (string) Str::ulid(),
                $definition['extension']
            );

            $reservation = $this->quotas->reserve(
                actor: $actor,
                album: $album,
                mediaType: $mediaType,
                originalBytes: $originalBytes,
                idempotencyKey: $idempotencyKey,
                originalPath: $originalPath
            );
        }

        // Use the generated private storage filename; never persist the client filename.
        $generatedFilename = basename($originalPath);

        $disk = Storage::disk('local');

        try {
            $storedPath = $disk->putFileAs(
                dirname($originalPath),
                $file,
                basename($originalPath)
            );

            if ($storedPath === false || $storedPath !== $originalPath) {
                throw new RuntimeException(
                    'Original media file could not be stored.'
                );
            }

            if (
                ! $disk->exists($originalPath)
                || (int) $disk->size($originalPath) !== $originalBytes
            ) {
                throw new RuntimeException(
                    'Stored original file size does not match uploaded file.'
                );
            }

            $media = DB::transaction(function () use (
                $actor,
                $event,
                $album,
                $reservation,
                $mediaType,
                $originalPath,
                $originalBytes,
                $mime,
                $generatedFilename
            ): Media {
                $lockedEvent = Event::query()
                    ->whereKey($event->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedAlbum = Album::query()
                    ->whereKey($album->getKey())
                    ->where('event_id', $lockedEvent->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedActor = User::query()
                    ->whereKey($actor->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                Gate::forUser($lockedActor)->authorize(
                    'upload',
                    [Media::class, $lockedAlbum, $lockedEvent]
                );

                $isSuperAdmin = $lockedActor->hasRole(\App\Support\Access\RoleNames::SUPER_ADMIN);
                $managerMembership = null;

                if (! $isSuperAdmin && $lockedActor->hasRole(\App\Support\Access\RoleNames::TEACHER)) {
                    $managerMembership = EventMembership::query()
                        ->where('event_id', $lockedEvent->getKey())
                        ->where('user_id', $lockedActor->getKey())
                        ->where('membership_role', 'manager')
                        ->where('status', 'active')
                        ->lockForUpdate()
                        ->first();
                }

                $approvalSource = $isSuperAdmin
                    ? 'super_admin'
                    : ($managerMembership !== null ? 'event_manager' : null);

                $media = Media::query()->create([
                    'album_id' => $lockedAlbum->getKey(),
                    'uploaded_by_user_id' => $lockedActor->getKey(),
                    'media_type' => $mediaType,
                    'original_disk' => 'local',
                    'original_path' => $originalPath,
                    'original_filename' => $generatedFilename,
                    'original_mime_type' => $mime,
                    'original_size_bytes' => $originalBytes,
                    'processing_status' => 'pending',
                    'moderation_status' => $approvalSource !== null ? 'approved' : 'pending',
                    'publication_status' => 'unpublished',
                    'reviewed_by_user_id' => $approvalSource !== null
                        ? $lockedActor->getKey()
                        : null,
                    'reviewed_at' => $approvalSource !== null ? now() : null,
                    'derived_size_bytes' => 0,
                    'processing_attempts' => 0,
                ]);

                $this->quotas->markProcessing($reservation, $media);

                if ($approvalSource !== null) {
                    MediaEvent::query()->create([
                        'media_id' => $media->getKey(),
                        'actor_user_id' => $lockedActor->getKey(),
                        'event_type' => 'approved',
                        'from_moderation_status' => 'pending',
                        'to_moderation_status' => 'approved',
                        'reason_code' => 'responsible_uploader_auto_approval',
                        'details' => [
                            'approval_source' => $approvalSource,
                        ],
                        'created_at' => now(),
                    ]);
                }

                return $media->fresh([
                    'album',
                    'uploadedBy',
                ]);
            }, 3);
        } catch (Throwable $exception) {
            try {
                $deleted = ! $disk->exists($originalPath);

                if (! $deleted) {
                    $disk->delete($originalPath);
                    $deleted = ! $disk->exists($originalPath);
                }

                if ($deleted) {
                    $this->quotas->release(
                        $reservation,
                        'upload_failed'
                    );
                } else {
                    Log::critical(
                        'Media upload cleanup failed; reservation retained.',
                        [
                            'reservation_id' => $reservation->getKey(),
                            'original_path' => $originalPath,
                        ]
                    );
                }
            } catch (Throwable $cleanupException) {
                Log::critical(
                    'Media upload cleanup raised an exception.',
                    [
                        'reservation_id' => $reservation->getKey(),
                        'original_path' => $originalPath,
                        'exception' => $cleanupException::class,
                    ]
                );
            }

            throw $exception;
        }

        // The database transaction has committed before dispatch.
        // If dispatch fails, keep the original file and reservation intact.
        try {
            ProcessMedia::dispatch($media->getKey())
                ->onConnection('media')
                ->onQueue('media');
        } catch (Throwable $dispatchException) {
            Log::critical(
                'Media upload committed but processing dispatch failed.',
                [
                    'media_id' => $media->getKey(),
                    'exception' => $dispatchException::class,
                ]
            );
        }

        return $media;
    }
}
