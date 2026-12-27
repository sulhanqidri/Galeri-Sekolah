<?php

namespace App\Console\Commands;

use App\Services\Operations\ServerDiskUsageMonitor;
use Illuminate\Console\Command;

final class MonitorServerStorage extends Command
{
    protected $signature = 'server:storage-monitor';

    protected $description = 'Check physical disk usage for the Galeri Sekolah media filesystem.';

    public function handle(ServerDiskUsageMonitor $monitor): int
    {
        $usage = $monitor->inspect();

        if (! $usage['available']) {
            $this->error('Kapasitas filesystem tidak dapat dibaca. Periksa SERVER_STORAGE_PATH dan hak aksesnya.');
            $this->line('Path: '.$usage['path']);

            return self::FAILURE;
        }

        $status = match ($usage['state']) {
            'critical' => 'KRITIS',
            'warning' => 'PERINGATAN',
            default => 'NORMAL',
        };

        $this->table(
            ['Filesystem', 'Terpakai', 'Tersedia', 'Total', 'Penggunaan', 'Status'],
            [[
                $usage['path'],
                $this->formatBytes($usage['used_bytes']),
                $this->formatBytes($usage['free_bytes']),
                $this->formatBytes($usage['total_bytes']),
                number_format($usage['usage_percentage'], 1).'%'
                    .' (peringatan '.$usage['warning_percentage'].'%, kritis '.$usage['critical_percentage'].'%)',
                $status,
            ]]
        );

        if ($usage['state'] === 'critical') {
            $this->error('Disk VPS hampir penuh. Segera periksa file backup, log, dan penggunaan disk lainnya.');
        } elseif ($usage['state'] === 'warning') {
            $this->warn('Penggunaan disk VPS sudah tinggi. Periksa kapasitas yang tersisa.');
        } else {
            $this->info('Penggunaan disk VPS masih dalam batas normal.');
        }

        return self::SUCCESS;
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KiB', 'MiB', 'GiB', 'TiB'];
        $value = (float) $bytes;
        $unit = 0;

        while ($value >= 1024 && $unit < count($units) - 1) {
            $value /= 1024;
            $unit++;
        }

        return number_format($value, 2).' '.$units[$unit];
    }
}
