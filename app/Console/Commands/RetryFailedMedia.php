<?php

namespace App\Console\Commands;

use App\Jobs\Media\ProcessMedia;
use App\Models\Media;
use App\Models\MediaUploadReservation;
use App\Services\Media\MediaStorageQuotaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class RetryFailedMedia extends Command
{
    protected $signature = 'media:retry-failed
                            {mediaId : Internal numeric ID of the failed media record}';

    protected $description = 'Safely retry a failed media item while preserving its original upload and storage quota accounting.';

    public function handle(MediaStorageQuotaService $quotas): int
    {
        $mediaId = filter_var(
            $this->argument('mediaId'),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($mediaId === false) {
            $this->error('Media ID harus berupa bilangan bulat positif.');

            return self::FAILURE;
        }

        $media = Media::query()->find($mediaId);

        if ($media === null) {
            $this->error('Data media tidak ditemukan.');

            return self::FAILURE;
        }

        if ($media->processing_status !== 'failed') {
            $this->error('Hanya media dengan status failed yang dapat diproses ulang.');

            return self::FAILURE;
        }

        $reservation = MediaUploadReservation::query()
            ->where('media_id', $media->getKey())
            ->first();

        if ($reservation === null) {
            $this->error('Reservasi penyimpanan untuk media ini tidak ditemukan.');

            return self::FAILURE;
        }

        if ($reservation->status !== 'committed') {
            $this->error(
                'Status reservasi bukan committed; pemulihan kuota otomatis dibatalkan.'
            );

            return self::FAILURE;
        }

        if ($media->original_disk !== 'local') {
            $this->error('Disk original media tidak didukung oleh perintah retry ini.');

            return self::FAILURE;
        }

        $disk = Storage::disk($media->original_disk);
        $workDirectory = 'media/work/'.$media->public_id;
        $derivedDirectory = 'media/derived/'.$media->public_id;

        try {
            if (! $disk->exists($media->original_path)) {
                $this->error('File original tidak ditemukan. Media tidak diubah.');

                return self::FAILURE;
            }

            $disk->deleteDirectory($workDirectory);
            $disk->deleteDirectory($derivedDirectory);

            if (
                $disk->allFiles($workDirectory) !== []
                || $disk->allFiles($derivedDirectory) !== []
            ) {
                $this->error('File sementara/hasil lama tidak berhasil dibersihkan. Retry dibatalkan.');

                return self::FAILURE;
            }

            $quotas->reopenFailedReservationForRetry($reservation, $media);

            ProcessMedia::dispatch($media->getKey())
                ->onConnection('media')
                ->onQueue('media');

            $this->info('Media #'.$media->getKey().' dikembalikan ke antrean pemrosesan.');
            $this->line('File original dipertahankan: '.$media->original_filename);
            $this->line('Status pemrosesan: pending');
            $this->line('Status moderasi: '.$media->moderation_status);

            return self::SUCCESS;
        } catch (Throwable $exception) {
            Log::error('Could not retry failed media.', [
                'media_id' => $media->getKey(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            $this->error('Retry gagal: '.$exception->getMessage());

            return self::FAILURE;
        }
    }
}
