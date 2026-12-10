<?php

namespace App\Services\Media;

use App\Models\Album;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\MediaStorageQuota;
use App\Models\MediaUploadReservation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use LogicException;

final class MediaStorageQuotaService
{
    /**
     * Atomically reserve application storage for an upload.
     */
    public function reserve(
        User $actor,
        Album $album,
        string $mediaType,
        int $originalBytes,
        string $idempotencyKey,
        string $originalPath
    ): MediaUploadReservation {
        $maxBytes = match ($mediaType) {
            'image' => (int) config('media.max_image_bytes'),
            'video' => (int) config('media.max_video_bytes'),
            default => 0,
        };

        $derivedAllowance = match ($mediaType) {
            'image' => (int) config('media.image_derived_reserve_bytes'),
            'video' => (int) config('media.video_derived_reserve_bytes'),
            default => 0,
        };

        if (
            $maxBytes <= 0
            || $derivedAllowance < 0
            || $originalBytes <= 0
            || $originalBytes > $maxBytes
        ) {
            throw ValidationException::withMessages([
                'file' => 'Ukuran atau jenis file tidak memenuhi batas upload.',
            ]);
        }

        if ($idempotencyKey === '' || strlen($idempotencyKey) > 64) {
            throw ValidationException::withMessages([
                'upload' => 'Kunci upload tidak valid.',
            ]);
        }

        if (
            ! str_starts_with($originalPath, 'media/originals/')
            || str_starts_with($originalPath, '/')
            || str_contains($originalPath, '..')
            || str_contains($originalPath, '\\')
        ) {
            throw new LogicException('Invalid private media original path.');
        }

        $totalReservation = $originalBytes + $derivedAllowance;

        return DB::transaction(function () use (
            $actor,
            $album,
            $originalBytes,
            $idempotencyKey,
            $originalPath,
            $totalReservation
        ): MediaUploadReservation {
            // A single locked quota row serializes all application uploads.
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $existing = MediaUploadReservation::query()
                ->where('uploaded_by_user_id', $actor->getKey())
                ->where('idempotency_key', $idempotencyKey)
                ->lockForUpdate()
                ->first();

            if ($existing !== null) {
                throw ValidationException::withMessages([
                    'upload' => 'Kunci upload sudah pernah digunakan. Gunakan kunci baru.',
                ]);
            }

            $available = $quota->quota_bytes
                - $quota->used_bytes
                - $quota->reserved_bytes;

            if ($totalReservation > $available) {
                throw ValidationException::withMessages([
                    'file' => 'Kuota penyimpanan Galeri Sekolah tidak mencukupi.',
                ]);
            }

            $quota->reserved_bytes += $totalReservation;
            $quota->save();

            return MediaUploadReservation::query()->create([
                'uploaded_by_user_id' => $actor->getKey(),
                'album_id' => $album->getKey(),
                'idempotency_key' => $idempotencyKey,
                'original_path' => $originalPath,
                'status' => 'reserved',
                'original_size_bytes' => $originalBytes,
                'reserved_bytes' => $totalReservation,
                'expires_at' => now()->addMinutes(
                    max(5, (int) config('media.reservation_ttl_minutes', 30))
                ),
            ]);
        }, 3);
    }

    /**
     * Attach a persisted Media record to its reservation.
     * The caller must include this operation in the transaction that creates
     * the Media record.
     */
    public function markProcessing(
        MediaUploadReservation $reservation,
        Media $media
    ): void {
        if (! $media->exists) {
            throw new LogicException('Media must be persisted before processing.');
        }

        DB::transaction(function () use ($reservation, $media): void {
            MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $locked = MediaUploadReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'reserved') {
                throw new LogicException('Reservation is not in reserved state.');
            }

            if (
                $locked->expires_at === null
                || $locked->expires_at->lessThanOrEqualTo(now())
            ) {
                throw ValidationException::withMessages([
                    'upload' => 'Reservasi upload sudah kedaluwarsa. Silakan unggah kembali.',
                ]);
            }

            if (
                (int) $locked->uploaded_by_user_id !== (int) $media->uploaded_by_user_id
                || (int) $locked->album_id !== (int) $media->album_id
                || $locked->original_path !== $media->original_path
                || (int) $locked->original_size_bytes !== (int) $media->original_size_bytes
            ) {
                throw new LogicException(
                    'Media metadata does not match its upload reservation.'
                );
            }

            if (! Storage::disk($media->original_disk)->exists($media->original_path)) {
                throw new LogicException('Original media file is not present in storage.');
            }

            $locked->fill([
                'media_id' => $media->getKey(),
                'status' => 'processing',
                'expires_at' => null,
            ])->save();

            MediaEvent::query()->create([
                'media_id' => $media->getKey(),
                'actor_user_id' => $media->uploaded_by_user_id,
                'event_type' => 'uploaded',
                'to_processing_status' => $media->processing_status,
                'to_moderation_status' => $media->moderation_status,
                'to_publication_status' => $media->publication_status,
                'details' => [
                    'reservation_public_id' => $locked->public_id,
                ],
            ]);
        }, 3);
    }

    /**
     * Release a reservation when the original upload was not committed.
     */
    public function release(
        MediaUploadReservation $reservation,
        string $reasonCode
    ): bool {
        return DB::transaction(function () use (
            $reservation,
            $reasonCode
        ): bool {
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $locked = MediaUploadReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'reserved') {
                return false;
            }

            if (
                $locked->original_path !== null
                && Storage::disk('local')->exists($locked->original_path)
            ) {
                throw new LogicException(
                    'Cannot release a reservation while its original file exists.'
                );
            }

            if ($quota->reserved_bytes < $locked->reserved_bytes) {
                throw new LogicException(
                    'Storage quota reservation accounting is inconsistent.'
                );
            }

            $quota->reserved_bytes -= $locked->reserved_bytes;
            $quota->save();

            $locked->fill([
                'status' => 'released',
                'finalized_at' => now(),
                'release_reason_code' => substr($reasonCode, 0, 64),
            ])->save();

            return true;
        }, 3);
    }

    /**
     * Expire an abandoned reservation after its grace period.
     *
     * The original file is removed while the reservation and global quota rows
     * are locked, so markProcessing() cannot commit the same reservation in
     * parallel with this cleanup.
     */
    public function expireReservation(
        MediaUploadReservation $reservation,
        \DateTimeInterface $expiredBefore
    ): bool {
        return DB::transaction(function () use (
            $reservation,
            $expiredBefore
        ): bool {
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $locked = MediaUploadReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $locked->status !== 'reserved'
                || $locked->expires_at === null
                || $locked->expires_at->greaterThan($expiredBefore)
            ) {
                return false;
            }

            if ($locked->original_path !== null) {
                $path = $locked->original_path;

                if (
                    ! str_starts_with($path, 'media/originals/')
                    || str_starts_with($path, '/')
                    || str_contains($path, '..')
                    || str_contains($path, '\\')
                ) {
                    throw new LogicException(
                        'Invalid original path on expired media reservation.'
                    );
                }

                $disk = Storage::disk('local');

                if ($disk->exists($path)) {
                    $disk->delete($path);

                    if ($disk->exists($path)) {
                        throw new LogicException(
                            'Could not remove original file for expired reservation.'
                        );
                    }
                }
            }

            if ($quota->reserved_bytes < $locked->reserved_bytes) {
                throw new LogicException(
                    'Storage quota reservation accounting is inconsistent.'
                );
            }

            $quota->reserved_bytes -= $locked->reserved_bytes;
            $quota->save();

            $locked->fill([
                'status' => 'expired',
                'expires_at' => null,
                'finalized_at' => now(),
                'release_reason_code' => 'reservation_expired',
            ])->save();

            return true;
        }, 3);
    }

    /**
     * Finalize a terminal processing failure.
     *
     * Only bytes that still exist on disk are charged to used storage.
     * The unused part of the reservation is released.
     */
    public function finalizeProcessingFailure(
        MediaUploadReservation $reservation,
        int $actualBytes,
        string $reasonCode
    ): void {
        if ($actualBytes < 0) {
            throw new LogicException('Actual stored bytes cannot be negative.');
        }

        DB::transaction(function () use (
            $reservation,
            $actualBytes,
            $reasonCode
        ): void {
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $locked = MediaUploadReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, ['committed', 'released', 'expired'], true)) {
                return;
            }

            if ($locked->status !== 'processing') {
                throw new LogicException(
                    'Only processing reservations can be finalized as failed.'
                );
            }

            if ($quota->reserved_bytes < $locked->reserved_bytes) {
                throw new LogicException(
                    'Storage quota reservation accounting is inconsistent.'
                );
            }

            $otherReservations = $quota->reserved_bytes
                - $locked->reserved_bytes;

            $remainingCapacity = $quota->quota_bytes
                - $quota->used_bytes
                - $otherReservations;

            if ($actualBytes > $remainingCapacity) {
                throw new LogicException(
                    'Retained media files exceed available storage capacity.'
                );
            }

            $quota->reserved_bytes = $otherReservations;
            $quota->used_bytes += $actualBytes;
            $quota->save();

            $locked->fill([
                'status' => $actualBytes > 0 ? 'committed' : 'released',
                'finalized_at' => now(),
                'expires_at' => null,
                'release_reason_code' => substr($reasonCode, 0, 64),
            ])->save();
        }, 3);
    }

    /**
     * Restore a failed media reservation so the original upload can be
     * processed again after a processor or filesystem fix.
     *
     * The failed-attempt finalizer previously moved the original bytes into
     * used_bytes and marked the reservation committed. This reverses that
     * accounting and reserves the original plus its derivative allowance.
     */
    public function reopenFailedReservationForRetry(
        MediaUploadReservation $reservation,
        Media $media
    ): void {
        DB::transaction(function () use ($reservation, $media): void {
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $lockedReservation = MediaUploadReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedMedia = Media::query()
                ->whereKey($media->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedMedia->processing_status !== 'failed'
                || $lockedReservation->status !== 'committed'
                || (int) $lockedReservation->media_id !== (int) $lockedMedia->getKey()
                || (int) $lockedReservation->uploaded_by_user_id !== (int) $lockedMedia->uploaded_by_user_id
                || (int) $lockedReservation->album_id !== (int) $lockedMedia->album_id
                || $lockedReservation->original_path !== $lockedMedia->original_path
            ) {
                throw new LogicException(
                    'Only a failed media item with its matching committed reservation can be retried.'
                );
            }

            if (
                $lockedMedia->original_disk !== 'local'
                || ! str_starts_with($lockedMedia->original_path, 'media/originals/')
                || str_starts_with($lockedMedia->original_path, '/')
                || str_contains($lockedMedia->original_path, '..')
                || str_contains($lockedMedia->original_path, '\\')
            ) {
                throw new LogicException('Failed media original path is not a valid private path.');
            }

            $disk = Storage::disk($lockedMedia->original_disk);

            if (
                ! $disk->exists($lockedMedia->original_path)
                || (int) $disk->size($lockedMedia->original_path)
                    !== (int) $lockedMedia->original_size_bytes
            ) {
                throw new LogicException(
                    'The original media file is missing or its size has changed; retry was not started.'
                );
            }

            $originalBytes = (int) $lockedMedia->original_size_bytes;

            if (
                $lockedReservation->reserved_bytes < $originalBytes
                || $quota->used_bytes < $originalBytes
            ) {
                throw new LogicException(
                    'Storage quota accounting cannot safely restore this media reservation.'
                );
            }

            $usedAfterRelease = $quota->used_bytes - $originalBytes;
            $availableAfterRelease = $quota->quota_bytes
                - $usedAfterRelease
                - $quota->reserved_bytes;

            if ($lockedReservation->reserved_bytes > $availableAfterRelease) {
                throw ValidationException::withMessages([
                    'storage' => 'Kuota penyimpanan tidak cukup untuk memproses ulang media ini.',
                ]);
            }

            $quota->used_bytes = $usedAfterRelease;
            $quota->reserved_bytes += $lockedReservation->reserved_bytes;
            $quota->save();

            $lockedReservation->fill([
                'status' => 'processing',
                'expires_at' => null,
                'finalized_at' => null,
                'release_reason_code' => null,
            ])->save();

            $lockedMedia->fill([
                'processing_status' => 'pending',
                'processing_error_code' => null,
                'processing_attempts' => 0,
                'width' => null,
                'height' => null,
                'duration_milliseconds' => null,
                'web_disk' => null,
                'web_path' => null,
                'web_mime_type' => null,
                'thumbnail_disk' => null,
                'thumbnail_path' => null,
                'poster_disk' => null,
                'poster_path' => null,
                'derived_size_bytes' => 0,
                'processed_at' => null,
            ])->save();

            MediaEvent::query()->create([
                'media_id' => $lockedMedia->getKey(),
                'actor_user_id' => null,
                'event_type' => 'processing_started',
                'from_processing_status' => 'failed',
                'to_processing_status' => 'pending',
                'reason_code' => 'manual_retry_after_processor_fix',
                'details' => [
                    'manual_retry_requested' => true,
                    'quota_reservation_restored_bytes' => $lockedReservation->reserved_bytes,
                ],
                'created_at' => now(),
            ]);
        }, 3);
    }

    /**
     * Convert a processing reservation into actual stored usage.
     *
     * The actual byte count includes original and all retained derivatives.
     */
    public function commit(
        MediaUploadReservation $reservation,
        int $actualBytes
    ): void {
        if ($actualBytes <= 0) {
            throw new LogicException('Committed storage size must be positive.');
        }

        DB::transaction(function () use (
            $reservation,
            $actualBytes
        ): void {
            $quota = MediaStorageQuota::query()
                ->where('scope_key', 'application')
                ->lockForUpdate()
                ->firstOrFail();

            $locked = MediaUploadReservation::query()
                ->whereKey($reservation->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'committed') {
                return;
            }

            if ($locked->status !== 'processing') {
                throw new LogicException(
                    'Only processing reservations can be committed.'
                );
            }

            if ($quota->reserved_bytes < $locked->reserved_bytes) {
                throw new LogicException(
                    'Storage quota reservation accounting is inconsistent.'
                );
            }

            $otherReservations = $quota->reserved_bytes
                - $locked->reserved_bytes;

            $remainingCapacity = $quota->quota_bytes
                - $quota->used_bytes
                - $otherReservations;

            if ($actualBytes > $remainingCapacity) {
                throw ValidationException::withMessages([
                    'storage' => 'Hasil pemrosesan melebihi kapasitas penyimpanan yang tersedia.',
                ]);
            }

            $quota->reserved_bytes = $otherReservations;
            $quota->used_bytes += $actualBytes;
            $quota->save();

            $locked->fill([
                'status' => 'committed',
                'finalized_at' => now(),
                'expires_at' => null,
            ])->save();
        }, 3);
    }
}
