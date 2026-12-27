<?php

namespace App\Services\Operations;

class ServerDiskUsageMonitor
{
    /**
     * Read physical filesystem capacity for the configured media path.
     * This is intentionally separate from the application's upload quota.
     *
     * @return array{
     *     available: bool,
     *     path: string,
     *     total_bytes?: int,
     *     used_bytes?: int,
     *     free_bytes?: int,
     *     usage_percentage?: float,
     *     warning_percentage?: float,
     *     critical_percentage?: float,
     *     state?: string
     * }
     */
    public function inspect(): array
    {
        $path = (string) config('server_storage.path', storage_path('app/private'));

        if (! is_dir($path)) {
            return [
                'available' => false,
                'path' => $path,
            ];
        }

        $totalBytes = @disk_total_space($path);
        $freeBytes = @disk_free_space($path);

        if (
            (! is_float($totalBytes) && ! is_int($totalBytes))
            || (! is_float($freeBytes) && ! is_int($freeBytes))
            || $totalBytes <= 0
            || $freeBytes < 0
            || $freeBytes > $totalBytes
        ) {
            return [
                'available' => false,
                'path' => $path,
            ];
        }

        $totalBytes = (int) $totalBytes;
        $freeBytes = (int) $freeBytes;
        $usedBytes = $totalBytes - $freeBytes;
        $usagePercentage = min(100, max(0, ($usedBytes / $totalBytes) * 100));
        [$warningPercentage, $criticalPercentage] = $this->thresholds();

        return [
            'available' => true,
            'path' => $path,
            'total_bytes' => $totalBytes,
            'used_bytes' => $usedBytes,
            'free_bytes' => $freeBytes,
            'usage_percentage' => $usagePercentage,
            'warning_percentage' => $warningPercentage,
            'critical_percentage' => $criticalPercentage,
            'state' => $this->classify($usagePercentage),
        ];
    }

    public function classify(float $percentage): string
    {
        [$warningPercentage, $criticalPercentage] = $this->thresholds();

        return match (true) {
            $percentage >= $criticalPercentage => 'critical',
            $percentage >= $warningPercentage => 'warning',
            default => 'normal',
        };
    }

    /**
     * @return array{float, float}
     */
    private function thresholds(): array
    {
        $warning = (float) config('server_storage.warning_percentage', 80);
        $critical = (float) config('server_storage.critical_percentage', 90);

        if (! is_finite($warning) || $warning <= 0 || $warning >= 100) {
            $warning = 80.0;
        }

        if (! is_finite($critical) || $critical <= $warning || $critical > 100) {
            $critical = max(90.0, $warning + 1.0);
        }

        return [$warning, min(100.0, $critical)];
    }
}
