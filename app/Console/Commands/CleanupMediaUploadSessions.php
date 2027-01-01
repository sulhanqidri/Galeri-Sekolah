<?php

namespace App\Console\Commands;

use App\Services\Media\ChunkedMediaUploadService;
use Illuminate\Console\Command;

final class CleanupMediaUploadSessions extends Command
{
    protected $signature = 'media:uploads:cleanup {--limit=100 : Maximum number of expired upload sessions to inspect}';

    protected $description = 'Remove expired temporary chunks and release abandoned media upload reservations.';

    public function handle(ChunkedMediaUploadService $uploads): int
    {
        $limit = max(1, min(1000, (int) $this->option('limit')));
        $count = $uploads->cleanupExpiredSessions($limit);

        $this->info("Expired media upload sessions cleaned: {$count}");

        return self::SUCCESS;
    }
}
