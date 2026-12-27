<?php

namespace Tests\Feature;

use App\Services\Operations\ServerDiskUsageMonitor;
use Tests\TestCase;

class ServerDiskUsageMonitorTest extends TestCase
{
    public function test_disk_usage_thresholds_are_classified_separately(): void
    {
        config([
            'server_storage.warning_percentage' => 80,
            'server_storage.critical_percentage' => 90,
        ]);

        $monitor = new ServerDiskUsageMonitor;

        $this->assertSame('normal', $monitor->classify(79.9));
        $this->assertSame('warning', $monitor->classify(80.0));
        $this->assertSame('warning', $monitor->classify(89.9));
        $this->assertSame('critical', $monitor->classify(90.0));
        $this->assertSame('critical', $monitor->classify(100.0));
    }

    public function test_invalid_threshold_configuration_falls_back_to_safe_defaults(): void
    {
        config([
            'server_storage.warning_percentage' => 95,
            'server_storage.critical_percentage' => 90,
        ]);

        $monitor = new ServerDiskUsageMonitor;

        $this->assertSame('normal', $monitor->classify(79.9));
        $this->assertSame('warning', $monitor->classify(95.0));
        $this->assertSame('critical', $monitor->classify(99.0));
    }
}
