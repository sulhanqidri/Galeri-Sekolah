<?php

namespace App\Services\Media;

use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class MediaModerationService
{
    public function decide(User $actor, Media $media, string $decision): Media
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new \InvalidArgumentException('Keputusan moderasi tidak valid.');
        }

        return DB::transaction(function () use ($actor, $media, $decision): Media {
            $lockedActor = User::query()
                ->whereKey($actor->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedMedia = Media::query()
                ->whereKey($media->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            Gate::forUser($lockedActor)->authorize(
                $decision === 'approved' ? 'approve' : 'reject',
                $lockedMedia
            );

            if ($lockedMedia->moderation_status !== 'pending') {
                throw ValidationException::withMessages([
                    'decision' => 'Media ini sudah memiliki keputusan tinjauan.',
                ]);
            }

            if (
                $decision === 'approved'
                && $lockedMedia->processing_status === 'failed'
            ) {
                throw ValidationException::withMessages([
                    'decision' => 'Media gagal diproses dan tidak dapat dipublikasikan.',
                ]);
            }

            $wasPublished = $lockedMedia->publication_status === 'published';

            $lockedMedia->fill([
                'moderation_status' => $decision,
                'reviewed_by_user_id' => $lockedActor->getKey(),
                'reviewed_at' => now(),
            ]);

            $shouldPublish = $decision === 'approved'
                && $lockedMedia->processing_status === 'ready'
                && ! $wasPublished;

            if ($shouldPublish) {
                $lockedMedia->fill([
                    'publication_status' => 'published',
                    'published_by_user_id' => $lockedActor->getKey(),
                    'published_at' => now(),
                ]);
            }

            $lockedMedia->save();

            MediaEvent::query()->create([
                'media_id' => $lockedMedia->getKey(),
                'actor_user_id' => $lockedActor->getKey(),
                'event_type' => $decision === 'approved' ? 'approved' : 'rejected',
                'from_moderation_status' => 'pending',
                'to_moderation_status' => $decision,
                'reason_code' => $decision === 'approved'
                    ? 'reviewer_approved'
                    : 'reviewer_rejected',
                'created_at' => now(),
            ]);

            if ($shouldPublish) {
                MediaEvent::query()->create([
                    'media_id' => $lockedMedia->getKey(),
                    'actor_user_id' => $lockedActor->getKey(),
                    'event_type' => 'published',
                    'from_publication_status' => 'unpublished',
                    'to_publication_status' => 'published',
                    'reason_code' => 'reviewer_approved_ready_media',
                    'created_at' => now(),
                ]);
            }

            return $lockedMedia->fresh([
                'album',
                'uploadedBy',
                'reviewedBy',
                'publishedBy',
            ]);
        }, 3);
    }
}
