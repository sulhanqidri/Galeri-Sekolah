<?php

return [
    // Monitor the filesystem that contains the local media disk by default.
    'path' => env('SERVER_STORAGE_PATH', storage_path('app/private')),

    // Thresholds for physical VPS disk usage. These do not change the app upload quota.
    'warning_percentage' => (float) env('SERVER_STORAGE_WARNING_PERCENTAGE', 80),
    'critical_percentage' => (float) env('SERVER_STORAGE_CRITICAL_PERCENTAGE', 90),
];
