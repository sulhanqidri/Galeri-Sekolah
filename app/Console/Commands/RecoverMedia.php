<?php

namespace App\Console\Commands;

use App\Jobs\Media\ProcessMedia;
use App\Models\Media;
use App\Models\MediaEvent;
use App\Models\MediaUploadReservation;
use App\Services\Media\MediaStorageQuotaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

final class RecoverMedia extends Command
{
    protected $signature = 'media:recover
                            {--apply : Apply the recovery actions}
                            {--limit=100 : Maximum reservations and media rows to inspect}';

    protected $description = 'Recover expired uploads and media processing jobs that were not queued.';

    public function handle(MediaStorageQuotaService $quotas): int
    {
        $limit = filter_var(
            $this->option('limit'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 1000]]
        );

        if ($limit === false) {
            $this->error('Option --limit must be between 1 and 1000.');

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $graceMinutes = max(
            1,
            (int) config('media.reservation_expiry_grace_minutes', 15)
        );
        $expiredBefore = now()->subMinutes($graceMinutes);

        $expiredReservations = MediaUploadReservation::query()
            ->where('status', 'reserved')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $expiredBefore)
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $queuedMediaIds = $this->queuedMediaIds();

        $mediaRows = Media::query()
            ->whereIn('processing_status', ['pending', 'processing'])
            ->whereExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('media_upload_reservations as media_reservations')
                    ->whereColumn('media_reservations.media_id', 'media.id')
                    ->where('media_reservations.status', 'processing');
            })
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $expiredCount = 0;
        $requeuedCount = 0;
        $skippedQueuedCount = 0;
        $skippedLeaseCount = 0;
        $skippedMaxAttemptsCount = 0;
        $errors = 0;

        $this->info($apply ? 'Mode: APPLY' : 'Mode: DRY RUN');
        $this->line('Reservation expiry grace: '.$graceMinutes.' minutes');
        $this->line('Processing lease: '.max(
            60,
            (int) config('media.processing_lease_seconds', 660)
        ).' seconds');

        foreach ($expiredReservations as $reservation) {
            if (! $apply) {
                $expiredCount++;

                continue;
            }

            try {
                if ($quotas->expireReservation($reservation, $expiredBefore)) {
                    $expiredCount++;
                }
            } catch (Throwable $exception) {
                $errors++;
                Log::error('Media reservation recovery could not expire a reservation.', [
                    'reservation_id' => $reservation->getKey(),
                    'exception' => $exception::class,
                ]);
                $this->warn('Could not expire reservation #'.$reservation->getKey().'.');
            }
        }

        $leaseSeconds = max(
            60,
            (int) config('media.processing_lease_seconds', 660)
        );
        $maximumAttempts = max(
            1,
            (int) config('media.max_processing_attempts', 3)
        );

        foreach ($mediaRows as $media) {
            $mediaId = (int) $media->getKey();

            if (isset($queuedMediaIds[$mediaId])) {
                $skippedQueuedCount++;

                continue;
            }

            if ((int) $media->processing_attempts >= $maximumAttempts) {
                $skippedMaxAttemptsCount++;

                Log::critical('Media recovery skipped an item at its processing attempt limit.', [
                    'media_id' => $mediaId,
                    'processing_attempts' => $media->processing_attempts,
                    'maximum_attempts' => $maximumAttempts,
                ]);

                continue;
            }

            if (
                $media->processing_status === 'processing'
                && $media->processing_error_code === null
            ) {
                $hasRecentStart = MediaEvent::query()
                    ->where('media_id', $mediaId)
                    ->where('event_type', 'processing_started')
                    ->where('created_at', '>=', now()->subSeconds($leaseSeconds))
                    ->exists();

                if ($hasRecentStart) {
                    $skippedLeaseCount++;

                    continue;
                }
            }

            if (! $apply) {
                $requeuedCount++;

                continue;
            }

            try {
                ProcessMedia::dispatch($mediaId)
                    ->onConnection('media')
                    ->onQueue('media');

                $requeuedCount++;

                Log::info('Media recovery dispatched a processing job.', [
                    'media_id' => $mediaId,
                    'processing_status' => $media->processing_status,
                    'processing_attempts' => $media->processing_attempts,
                ]);
            } catch (Throwable $exception) {
                $errors++;
                Log::error('Media recovery could not dispatch a processing job.', [
                    'media_id' => $mediaId,
                    'exception' => $exception::class,
                ]);
                $this->warn('Could not dispatch media #'.$mediaId.'.');
            }
        }

        $this->newLine();
        $this->table(
            ['Action', 'Count'],
            [
                ['Expired reservations', $expiredCount],
                ['Processing jobs dispatched / planned', $requeuedCount],
                ['Skipped because queue already contains a job', $skippedQueuedCount],
                ['Skipped because processing lease is active', $skippedLeaseCount],
                ['Skipped at maximum processing attempts (manual review)', $skippedMaxAttemptsCount],
                ['Errors', $errors],
            ]
        );

        if (! $apply) {
            $this->comment('No changes were made. Run with --apply to execute this plan.');
        }

        if ($errors > 0) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * Return media IDs whose ProcessMedia jobs are already queued or reserved.
     *
     * @return array<int, bool>
     */
    private function queuedMediaIds(): array
    {
        $connection = config('queue.connections.media', []);
        $table = $connection['table'] ?? 'jobs';
        $queue = $connection['queue'] ?? 'media';

        $databaseConnection = $connection['connection']
            ?? config('database.default');

        $payloads = DB::connection($databaseConnection)
            ->table($table)
            ->where('queue', $queue)
            ->where('payload', 'like', '%ProcessMedia%')
            ->pluck('payload');

        $mediaIds = [];

        foreach ($payloads as $rawPayload) {
            $payload = json_decode($rawPayload, true);

            if (
                ! is_array($payload)
                || ($payload['displayName'] ?? null) !== ProcessMedia::class
            ) {
                continue;
            }

            $serializedCommand = $payload['data']['command'] ?? null;

            if (
                is_string($serializedCommand)
                && preg_match('/s:7:"mediaId";i:(\d+);/', $serializedCommand, $matches) === 1
            ) {
                $mediaIds[(int) $matches[1]] = true;
            }
        }

        return $mediaIds;
    }
}
