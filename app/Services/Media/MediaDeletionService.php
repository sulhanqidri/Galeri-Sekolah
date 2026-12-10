<?php

namespace App\Services\Media;

use App\Models\Album;
use App\Models\Event;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\MediaStorageQuota;
use App\Models\MediaUploadReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

final class MediaDeletionService
{
    public function delete(
        User $actor,
        Event $event,
        Album $album,
        Media $media
    ): void {
        abort_unless(
            (int) $album->event_id === (int) $event->getKey()
            && (int) $media->album_id === (int) $album->getKey(),
            404
        );

        Gate::forUser($actor)->authorize('delete', $media);

        DB::transaction(function () use ($actor, $event, $album, $media): void {
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $lockedMedia = Media::query()
                ->whereKey($media->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                (int) $lockedMedia->album_id === (int) $album->getKey(),
                404
            );

            Gate::forUser($actor)->authorize('delete', $lockedMedia);

            if (! in_array($lockedMedia->processing_status, ['ready', 'failed'], true)) {
                throw ValidationException::withMessages([
                    'media' => 'Media yang masih menunggu atau sedang diproses belum dapat dihapus. Coba lagi setelah pemrosesan selesai.',
                ]);
            }

            $reservation = MediaUploadReservation::query()
                ->where('media_id', $lockedMedia->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! in_array($reservation->status, ['committed', 'released'], true)) {
                throw ValidationException::withMessages([
                    'media' => 'Reservasi penyimpanan media belum selesai. Media belum dapat dihapus.',
                ]);
            }

            $disk = Storage::disk('local');
            $paths = $this->mediaPaths($lockedMedia);

            foreach ($paths as $path) {
                if (! $disk->exists($path)) {
                    continue;
                }

                $deleted = $disk->delete($path);

                if (! $deleted || $disk->exists($path)) {
                    throw new RuntimeException(
                        'File media tidak dapat dihapus dari penyimpanan: '.$path
                    );
                }
            }

            $reclaimedBytes = 0;

            if ($reservation->status === 'committed') {
                $reclaimedBytes = (int) $lockedMedia->original_size_bytes
                    + (int) $lockedMedia->derived_size_bytes;

                if ($reclaimedBytes < 0 || $quota->used_bytes < $reclaimedBytes) {
                    throw new LogicException(
                        'Storage quota usage is inconsistent; media was not removed from the database.'
                    );
                }

                $quota->used_bytes -= $reclaimedBytes;
                $quota->save();
            }

            MediaEvent::query()->create([
                'media_id' => $lockedMedia->getKey(),
                'actor_user_id' => $actor->getKey(),
                'event_type' => 'deleted',
                'from_processing_status' => $lockedMedia->processing_status,
                'from_moderation_status' => $lockedMedia->moderation_status,
                'from_publication_status' => $lockedMedia->publication_status,
                'reason_code' => 'media_deleted_by_authorized_user',
                'details' => [
                    'event_id' => $event->getKey(),
                    'album_id' => $album->getKey(),
                    'storage_reclaimed_bytes' => $reclaimedBytes,
                ],
                'created_at' => now(),
            ]);

            $lockedMedia->delete();
        }, 3);
    }

    /**
     * @return list<string>
     */
    private function mediaPaths(Media $media): array
    {
        $paths = [];

        if (
            $media->original_disk !== 'local'
            || ! is_string($media->original_path)
            || ! $this->validPath(
                $media->original_path,
                'media/originals/'
            )
        ) {
            throw new LogicException('Original media path is not a valid private storage path.');
        }

        $paths[] = $media->original_path;

        foreach ([
            ['disk' => $media->web_disk, 'path' => $media->web_path],
            ['disk' => $media->thumbnail_disk, 'path' => $media->thumbnail_path],
            ['disk' => $media->poster_disk, 'path' => $media->poster_path],
        ] as $file) {
            if ($file['path'] === null) {
                continue;
            }

            if (
                $file['disk'] !== 'local'
                || ! is_string($file['path'])
                || ! $this->validPath(
                    $file['path'],
                    'media/derived/'.$media->public_id.'/'
                )
            ) {
                throw new LogicException('Derived media path is not a valid private storage path.');
            }

            $paths[] = $file['path'];
        }

        return array_values(array_unique($paths));
    }

    private function validPath(string $path, string $prefix): bool
    {
        return str_starts_with($path, $prefix)
            && ! str_starts_with($path, '/')
            && ! str_contains($path, '..')
            && ! str_contains($path, '\\');
    }
}
