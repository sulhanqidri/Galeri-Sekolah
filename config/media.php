<?php

return [
    'max_image_bytes' => (int) env('MEDIA_MAX_IMAGE_BYTES', 20 * 1024 * 1024),
    'max_video_bytes' => (int) env('MEDIA_MAX_VIDEO_BYTES', 90 * 1024 * 1024),

    'max_video_duration_seconds' => (int) env(
        'MEDIA_MAX_VIDEO_DURATION_SECONDS',
        600
    ),

    'max_image_pixels' => (int) env(
        'MEDIA_MAX_IMAGE_PIXELS',
        40000000
    ),

    'max_video_pixels' => (int) env(
        'MEDIA_MAX_VIDEO_PIXELS',
        20000000
    ),

    'image_derived_reserve_bytes' => (int) env(
        'MEDIA_IMAGE_DERIVED_RESERVE_BYTES',
        10 * 1024 * 1024
    ),

    'video_derived_reserve_bytes' => (int) env(
        'MEDIA_VIDEO_DERIVED_RESERVE_BYTES',
        90 * 1024 * 1024
    ),

    'reservation_ttl_minutes' => (int) env(
        'MEDIA_RESERVATION_TTL_MINUTES',
        30
    ),
];
