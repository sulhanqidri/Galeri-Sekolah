<?php

namespace App\Jobs\Media;

use App\Models\Album;
use App\Models\EventMembership;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\MediaUploadReservation;
use App\Models\User;
use App\Support\Access\RoleNames;
use App\Services\Media\MediaStorageQuotaService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Throwable;
use RuntimeException;
use JsonException;

final class ProcessMedia implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 540;

    public array $backoff = [30, 120];

    public function __construct(
        public readonly int $mediaId
    ) {
        $this->onConnection('media');
        $this->onQueue('media');
    }

    public function handle(MediaStorageQuotaService $quotas): void
    {
        $media = Media::query()->findOrFail($this->mediaId);

        if (in_array($media->processing_status, ['ready', 'failed'], true)) {
            return;
        }

        $reservation = MediaUploadReservation::query()
            ->where('media_id', $media->getKey())
            ->firstOrFail();

        if ($reservation->status !== 'processing') {
            throw new RuntimeException(
                'Media upload reservation is not in processing state.'
            );
        }

        if (! $this->claimForProcessing()) {
            return;
        }

        $disk = null;
        $workDirectory = 'media/work/'.$media->public_id;

        try {
            $disk = Storage::disk($media->original_disk);

            $originalPath = $media->original_path;
            $finalDirectory = 'media/derived/'.$media->public_id;

            if (! $disk->exists($originalPath)) {
                throw new RuntimeException('Original media file is missing.');
            }

            // Start each attempt with a clean working and output directory.
            $disk->deleteDirectory($workDirectory);
            $disk->deleteDirectory($finalDirectory);
            $disk->makeDirectory($workDirectory);

            $source = $disk->path($originalPath);
            $workRoot = $disk->path($workDirectory);

            $result = $media->media_type === 'image'
                ? $this->processImage($media, $source, $workRoot)
                : $this->processVideo($media, $source, $workRoot);

            $disk->makeDirectory($finalDirectory);

            $finalFiles = [];
            $workRootReal = realpath($workRoot);
            $finalDirectoryPath = $disk->path($finalDirectory);
            $finalDirectoryReal = realpath($finalDirectoryPath);

            if ($workRootReal === false || $finalDirectoryReal === false) {
                throw new RuntimeException(
                    'Media work or final directory is not accessible.'
                );
            }

            foreach ($result['files'] as $name => $processedFile) {
                if (
                    ! is_string($name)
                    || $name === ''
                    || basename($name) !== $name
                    || str_contains($name, '\\')
                ) {
                    throw new RuntimeException('Processed media output name is invalid.');
                }

                $sourceReal = realpath($processedFile);
                $workPrefix = rtrim($workRootReal, DIRECTORY_SEPARATOR)
                    . DIRECTORY_SEPARATOR;

                if (
                    $sourceReal === false
                    || ! is_file($sourceReal)
                    || ! str_starts_with($sourceReal, $workPrefix)
                ) {
                    throw new RuntimeException(
                        'Processed media output is missing or outside its work directory.'
                    );
                }

                $target = $finalDirectory.'/'.$name;
                $targetPath = $finalDirectoryPath.DIRECTORY_SEPARATOR.$name;
                $targetParentReal = realpath(dirname($targetPath));

                if ($targetParentReal !== $finalDirectoryReal) {
                    throw new RuntimeException(
                        'Processed media target is outside its final directory.'
                    );
                }

                // The processor returns absolute paths from the local disk.
                // Flysystem move() expects disk-relative paths, so move the
                // validated local files with rename() instead.
                if (! rename($sourceReal, $targetPath) || ! is_file($targetPath)) {
                    throw new RuntimeException(
                        'Could not move processed media to its final location.'
                    );
                }

                $finalFiles[$name] = $target;
            }

            $derivedBytes = 0;

            foreach ($finalFiles as $relativeFile) {
                $derivedBytes += (int) $disk->size($relativeFile);
            }

            if ($derivedBytes <= 0) {
                throw new RuntimeException('Media processor produced empty output.');
            }

            $this->finalizeSuccess(
                $media,
                $result,
                $finalFiles,
                $derivedBytes,
                $quotas
            );
        } catch (Throwable $exception) {
            $this->markAttemptFailed($exception);

            throw $exception;
        } finally {
            if ($disk !== null) {
                try {
                    $disk->deleteDirectory($workDirectory);
                } catch (Throwable $cleanupException) {
                    Log::warning('Could not remove temporary media work directory.', [
                        'media_id' => $this->mediaId,
                        'exception' => $cleanupException::class,
                    ]);
                }
            }
        }
    }

    private function markAttemptFailed(Throwable $exception): void
    {
        try {
            DB::transaction(function (): void {
                $media = Media::query()
                    ->whereKey($this->mediaId)
                    ->lockForUpdate()
                    ->first();

                if ($media === null || $media->processing_status !== 'processing') {
                    return;
                }

                $media->processing_error_code = 'processing_attempt_failed';
                $media->save();
            }, 3);

            Log::warning('Media processing attempt failed and may be retried.', [
                'media_id' => $this->mediaId,
                'exception' => $exception::class,
                'message' => mb_substr($exception->getMessage(), 0, 500),
            ]);
        } catch (Throwable $markException) {
            Log::critical('Could not record failed media processing attempt.', [
                'media_id' => $this->mediaId,
                'exception' => $markException::class,
            ]);
        }
    }

    private function claimForProcessing(): bool
    {
        return DB::transaction(function (): bool {
            $media = Media::query()
                ->whereKey($this->mediaId)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($media->processing_status, ['ready', 'failed'], true)) {
                return false;
            }

            $leaseSeconds = max(
                60,
                (int) config('media.processing_lease_seconds', 660)
            );

            if (
                $media->processing_status === 'processing'
                && $media->processing_error_code === null
            ) {
                $hasRecentStart = MediaEvent::query()
                    ->where('media_id', $media->getKey())
                    ->where('event_type', 'processing_started')
                    ->where('created_at', '>=', now()->subSeconds($leaseSeconds))
                    ->exists();

                // A second dispatch must not interrupt a worker holding a live lease.
                if ($hasRecentStart) {
                    return false;
                }
            }

            $maximumAttempts = max(
                1,
                (int) config('media.max_processing_attempts', 3)
            );

            if ((int) $media->processing_attempts >= $maximumAttempts) {
                throw new RuntimeException(
                    'Maximum media processing attempts have been reached.'
                );
            }

            $previous = $media->processing_status;

            $media->fill([
                'processing_status' => 'processing',
                'processing_attempts' => (int) $media->processing_attempts + 1,
                'processing_error_code' => null,
            ])->save();

            MediaEvent::query()->create([
                'media_id' => $media->getKey(),
                'actor_user_id' => null,
                'event_type' => 'processing_started',
                'from_processing_status' => $previous,
                'to_processing_status' => 'processing',
                'details' => [
                    'attempt' => (int) $media->processing_attempts,
                    'lease_seconds' => $leaseSeconds,
                ],
            ]);

            return true;
        }, 3);
    }

    /**
     * @return array{
     *     files: array<string,string>,
     *     width:int,
     *     height:int,
     *     duration:int|null,
     *     web_mime:string,
     *     thumbnail:string|null,
     *     poster:string|null
     * }
     */
    private function processImage(
        Media $media,
        string $source,
        string $workRoot
    ): array {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $actualMime = $finfo->file($source);

        if ($actualMime !== $media->original_mime_type) {
            throw new RuntimeException('Image MIME type does not match stored metadata.');
        }

        $normalized = $workRoot.'/normalized.v';
        $web = $workRoot.'/image.webp';
        $thumbnail = $workRoot.'/thumbnail.webp';

        $webQuality = max(65, min(95, (int) config('media.image_web_quality', 82)));
        $thumbnailQuality = max(60, min(90, (int) config('media.image_thumbnail_quality', 76)));
        $webEffort = max(0, min(6, (int) config('media.image_web_effort', 5)));
        $webDimension = max(480, min(4096, (int) config('media.image_max_dimension', 1920)));
        $thumbnailDimension = max(160, min(960, (int) config('media.image_thumbnail_dimension', 480)));

        $this->run(
            ['vips', 'autorot', $source, $normalized],
            180
        );

        $width = (int) $this->run(
            ['vipsheader', '-f', 'width', $normalized],
            30
        );

        $height = (int) $this->run(
            ['vipsheader', '-f', 'height', $normalized],
            30
        );

        $pixels = $width * $height;
        $maximumPixels = (int) config('media.max_image_pixels', 40000000);

        if (
            $width <= 0
            || $height <= 0
            || $pixels > $maximumPixels
        ) {
            throw new RuntimeException('Image dimensions exceed processing limits.');
        }

        // Preserve more detail for small originals; large sources are already
        // reduced to the delivery dimension and can use slightly stronger compression.
        if ($pixels <= 2000000) {
            $webQuality = min(90, $webQuality + 3);
        } elseif ($pixels >= 20000000) {
            $webQuality = max(74, $webQuality - 2);
        }

        $this->run(
            [
                'vips', 'thumbnail',
                $normalized,
                $web.'[Q='.$webQuality.',effort='.$webEffort.',smart_subsample=true,strip=true]',
                (string) $webDimension,
                '--height',
                (string) $webDimension,
                '--size',
                'down',
            ],
            180
        );

        $this->run(
            [
                'vips', 'thumbnail',
                $normalized,
                $thumbnail.'[Q='.$thumbnailQuality.',effort='.$webEffort.',smart_subsample=true,strip=true]',
                (string) $thumbnailDimension,
                '--height',
                (string) $thumbnailDimension,
                '--size',
                'down',
            ],
            180
        );

        if (! is_file($web) || ! is_file($thumbnail)) {
            throw new RuntimeException('Image derivatives were not generated.');
        }

        return [
            'files' => [
                'image.webp' => $web,
                'thumbnail.webp' => $thumbnail,
            ],
            'width' => $width,
            'height' => $height,
            'duration' => null,
            'web_mime' => 'image/webp',
            'thumbnail' => 'thumbnail.webp',
            'poster' => null,
        ];
    }

    /**
     * @return array{
     *     files: array<string,string>,
     *     width:int,
     *     height:int,
     *     duration:int,
     *     web_mime:string,
     *     thumbnail:null,
     *     poster:string
     * }
     */
    private function processVideo(
        Media $media,
        string $source,
        string $workRoot
    ): array {
        $probeOutput = $this->run(
            [
                'ffprobe',
                '-v', 'error',
                '-show_entries', 'format=duration:stream=codec_type,width,height',
                '-of', 'json',
                $source,
            ],
            30
        );

        try {
            $probe = json_decode(
                $probeOutput,
                true,
                32,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'Video metadata could not be decoded.',
                previous: $exception
            );
        }

        $videoStreams = array_values(array_filter(
            $probe['streams'] ?? [],
            static fn (array $stream): bool =>
                ($stream['codec_type'] ?? null) === 'video'
        ));

        if ($videoStreams === []) {
            throw new RuntimeException('No video stream was found.');
        }

        $stream = $videoStreams[0];

        $width = (int) ($stream['width'] ?? 0);
        $height = (int) ($stream['height'] ?? 0);
        $durationSeconds = (float) ($probe['format']['duration'] ?? 0);

        $maximumDuration = (int) config(
            'media.max_video_duration_seconds',
            600
        );

        $maximumPixels = (int) config(
            'media.max_video_pixels',
            20000000
        );

        if (
            $width <= 0
            || $height <= 0
            || ($width * $height) > $maximumPixels
            || $durationSeconds <= 0
            || $durationSeconds > $maximumDuration
            || max($width, $height) > 4096
        ) {
            throw new RuntimeException('Video dimensions or duration exceed processing limits.');
        }

        $video = $workRoot.'/video.mp4';
        $poster = $workRoot.'/poster.jpg';

        $videoCrf = max(20, min(32, (int) config('media.video_crf', 27)));
        $sourcePixels = $width * $height;

        // Low-resolution sources get a lower CRF to avoid compounding softness.
        // Very large sources can tolerate a slightly higher CRF after downscaling.
        if ($sourcePixels <= (1280 * 720)) {
            $videoCrf = max(22, $videoCrf - 1);
        } elseif ($sourcePixels >= (3840 * 2160)) {
            $videoCrf = min(30, $videoCrf + 1);
        }

        $videoThreads = max(1, min(2, (int) config('media.video_threads', 1)));
        $videoDimension = max(480, min(4096, (int) config('media.video_max_dimension', 1920)));
        $videoAudioBitrate = (string) config('media.video_audio_bitrate', '96k');
        $videoPreset = (string) config('media.video_preset', 'faster');

        if (! in_array($videoPreset, ['ultrafast', 'superfast', 'veryfast', 'faster', 'fast', 'medium'], true)) {
            $videoPreset = 'faster';
        }

        // Scale down oversized sources only. min(iw,ih) prevents low-resolution
        // recordings from being enlarged and falsely presented as HD.
        $scaleFilter = "scale=w='min({$videoDimension},iw)':h='min({$videoDimension},ih)':force_original_aspect_ratio=decrease:force_divisible_by=2";

        $this->run(
            [
                'ffmpeg',
                '-hide_banner',
                '-nostdin',
                '-y',
                '-i', $source,
                '-map', '0:v:0',
                '-map', '0:a:0?',
                '-sn',
                '-dn',
                '-vf', $scaleFilter,
                '-c:v', 'libx264',
                '-preset', $videoPreset,
                '-crf', (string) $videoCrf,
                '-threads', (string) $videoThreads,
                '-pix_fmt', 'yuv420p',
                '-c:a', 'aac',
                '-b:a', $videoAudioBitrate,
                '-movflags', '+faststart',
                '-t', (string) $maximumDuration,
                $video,
            ],
            420
        );

        $seek = min(2.0, max(0.1, $durationSeconds / 10));

        $this->run(
            [
                'ffmpeg',
                '-hide_banner',
                '-nostdin',
                '-y',
                '-ss', (string) $seek,
                '-i', $source,
                '-map', '0:v:0',
                '-frames:v', '1',
                '-vf', "scale=w='min(640,iw)':h='min(640,ih)':force_original_aspect_ratio=decrease:force_divisible_by=2",
                '-q:v', '3',
                $poster,
            ],
            60
        );

        if (! is_file($video) || ! is_file($poster)) {
            throw new RuntimeException('Video derivatives were not generated.');
        }

        return [
            'files' => [
                'video.mp4' => $video,
                'poster.jpg' => $poster,
            ],
            'width' => $width,
            'height' => $height,
            'duration' => (int) round($durationSeconds * 1000),
            'web_mime' => 'video/mp4',
            'thumbnail' => null,
            'poster' => 'poster.jpg',
        ];
    }

    private function run(array $command, int $timeout): string
    {
        $process = new Process($command);
        $process->setTimeout($timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            $error = trim($process->getErrorOutput());

            throw new RuntimeException(
                'Media command failed: '.implode(' ', array_slice($command, 0, 2))
                .' (exit '.$process->getExitCode().'): '
                .mb_substr($error, 0, 1000)
            );
        }

        return trim($process->getOutput());
    }

    private function finalizeSuccess(
        Media $media,
        array $result,
        array $finalFiles,
        int $derivedBytes,
        MediaStorageQuotaService $quotas
    ): void {
        DB::transaction(function () use (
            $media,
            $result,
            $finalFiles,
            $derivedBytes,
            $quotas
        ): void {
            $reservation = MediaUploadReservation::query()
                ->where('media_id', $media->getKey())
                ->firstOrFail();

            $quotas->commit(
                $reservation,
                (int) $media->original_size_bytes + $derivedBytes
            );

            $lockedMedia = Media::query()
                ->whereKey($media->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMedia->processing_status === 'ready') {
                return;
            }

            $autoApprovalSource = null;

            // Backfill an approval for uploads already queued before the
            // automatic approval rule was deployed, when the uploader is
            // still an active Super Admin or the active event manager.
            if ($lockedMedia->moderation_status === 'pending') {
                $uploader = User::query()->find($lockedMedia->uploaded_by_user_id);

                if (
                    $uploader !== null
                    && $uploader->account_status === 'active'
                    && $uploader->hasRole(RoleNames::SUPER_ADMIN)
                ) {
                    $autoApprovalSource = 'super_admin';
                } elseif (
                    $uploader !== null
                    && $uploader->account_status === 'active'
                    && $uploader->hasRole(RoleNames::TEACHER)
                ) {
                    $eventId = Album::query()
                        ->whereKey($lockedMedia->album_id)
                        ->value('event_id');

                    $managerMembership = $eventId === null
                        ? null
                        : EventMembership::query()
                            ->where('event_id', $eventId)
                            ->where('user_id', $uploader->getKey())
                            ->where('membership_role', 'manager')
                            ->where('status', 'active')
                            ->lockForUpdate()
                            ->first();

                    if ($managerMembership !== null) {
                        $autoApprovalSource = 'event_manager';
                    }
                }

                if ($autoApprovalSource !== null) {
                    $lockedMedia->fill([
                        'moderation_status' => 'approved',
                        'reviewed_by_user_id' => $uploader->getKey(),
                        'reviewed_at' => now(),
                    ])->save();

                    MediaEvent::query()->create([
                        'media_id' => $lockedMedia->getKey(),
                        'actor_user_id' => $uploader->getKey(),
                        'event_type' => 'approved',
                        'from_moderation_status' => 'pending',
                        'to_moderation_status' => 'approved',
                        'reason_code' => 'responsible_uploader_auto_approval',
                        'details' => [
                            'approval_source' => $autoApprovalSource,
                            'applied_during_processing' => true,
                        ],
                        'created_at' => now(),
                    ]);
                }
            }

            $base = 'media/derived/'.$lockedMedia->public_id;
            $shouldPublish = $lockedMedia->moderation_status === 'approved'
                && $lockedMedia->publication_status !== 'published';
            $publisherId = $lockedMedia->reviewed_by_user_id
                ?? $lockedMedia->uploaded_by_user_id;

            $mediaUpdates = [
                'processing_status' => 'ready',
                'processing_error_code' => null,
                'width' => $result['width'],
                'height' => $result['height'],
                'duration_milliseconds' => $result['duration'],
                'web_disk' => 'local',
                'web_path' => $finalFiles[
                    $lockedMedia->media_type === 'image'
                        ? 'image.webp'
                        : 'video.mp4'
                ],
                'web_mime_type' => $result['web_mime'],
                'thumbnail_disk' => $result['thumbnail'] !== null ? 'local' : null,
                'thumbnail_path' => $result['thumbnail'] !== null
                    ? $finalFiles['thumbnail.webp']
                    : null,
                'poster_disk' => $result['poster'] !== null ? 'local' : null,
                'poster_path' => $result['poster'] !== null
                    ? $finalFiles['poster.jpg']
                    : null,
                'derived_size_bytes' => $derivedBytes,
                'processed_at' => now(),
            ];

            if ($shouldPublish) {
                $mediaUpdates['publication_status'] = 'published';
                $mediaUpdates['published_by_user_id'] = $publisherId;
                $mediaUpdates['published_at'] = now();
            }

            $lockedMedia->fill($mediaUpdates)->save();

            MediaEvent::query()->create([
                'media_id' => $lockedMedia->getKey(),
                'actor_user_id' => null,
                'event_type' => 'processing_completed',
                'from_processing_status' => 'processing',
                'to_processing_status' => 'ready',
                'details' => [
                    'derived_size_bytes' => $derivedBytes,
                    'output_directory' => $base,
                ],
                'created_at' => now(),
            ]);

            if ($shouldPublish) {
                MediaEvent::query()->create([
                    'media_id' => $lockedMedia->getKey(),
                    'actor_user_id' => $publisherId,
                    'event_type' => 'published',
                    'from_publication_status' => 'unpublished',
                    'to_publication_status' => 'published',
                    'reason_code' => 'automatic_publication_after_processing',
                    'details' => [
                        'publication_source' => $autoApprovalSource ?? 'previously_approved',
                    ],
                    'created_at' => now(),
                ]);
            }
        }, 3);
    }

    public function failed(?Throwable $exception): void
    {
        try {
            $media = Media::query()->find($this->mediaId);

            if ($media === null) {
                return;
            }

            if (in_array($media->processing_status, ['ready', 'failed'], true)) {
                return;
            }

            $reservation = MediaUploadReservation::query()
                ->where('media_id', $media->getKey())
                ->first();

            if ($reservation === null) {
                Log::critical('Failed media job has no upload reservation.', [
                    'media_id' => $media->getKey(),
                ]);

                return;
            }

            $disk = Storage::disk($media->original_disk);

            $workDirectory = 'media/work/'.$media->public_id;
            $finalDirectory = 'media/derived/'.$media->public_id;

            $disk->deleteDirectory($workDirectory);
            $disk->deleteDirectory($finalDirectory);

            $retainedDerivedBytes = 0;

            foreach ($disk->allFiles($finalDirectory) as $path) {
                $retainedDerivedBytes += (int) $disk->size($path);
            }

            $originalBytes = $disk->exists($media->original_path)
                ? (int) $disk->size($media->original_path)
                : 0;

            $actualBytes = $originalBytes + $retainedDerivedBytes;

            $quotas = app(MediaStorageQuotaService::class);

            DB::transaction(function () use (
                $media,
                $reservation,
                $quotas,
                $actualBytes,
                $retainedDerivedBytes
            ): void {
                $quotas->finalizeProcessingFailure(
                    $reservation,
                    $actualBytes,
                    'processing_failed'
                );

                $lockedMedia = Media::query()
                    ->whereKey($media->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedMedia->processing_status === 'ready') {
                    return;
                }

                $lockedMedia->fill([
                    'processing_status' => 'failed',
                    'processing_error_code' => 'processing_failed',
                    'derived_size_bytes' => $retainedDerivedBytes,
                ])->save();

                MediaEvent::query()->create([
                    'media_id' => $lockedMedia->getKey(),
                    'actor_user_id' => null,
                    'event_type' => 'processing_failed',
                    'from_processing_status' => 'processing',
                    'to_processing_status' => 'failed',
                    'reason_code' => 'processing_failed',
                    'details' => [
                        'original_retained_bytes' => $actualBytes - $retainedDerivedBytes,
                        'derived_retained_bytes' => $retainedDerivedBytes,
                    ],
                ]);
            }, 3);

            Log::error('Media processing exhausted its queue attempts.', [
                'media_id' => $media->getKey(),
                'exception' => $exception?->getMessage(),
            ]);
        } catch (Throwable $failureException) {
            // Keep the reservation intact if cleanup or accounting fails.
            // This is conservative: it avoids making retained files unaccounted.
            Log::critical('Could not finalize failed media processing.', [
                'media_id' => $this->mediaId,
                'exception' => $failureException->getMessage(),
            ]);
        }
    }
}
