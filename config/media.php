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

    // Image delivery stays in broadly compatible WebP. Do not upscale sources.
    'image_web_quality' => (int) env('MEDIA_IMAGE_WEB_QUALITY', 82),
    'image_thumbnail_quality' => (int) env('MEDIA_IMAGE_THUMBNAIL_QUALITY', 76),
    'image_web_effort' => (int) env('MEDIA_IMAGE_WEB_EFFORT', 5),
    'image_max_dimension' => (int) env('MEDIA_IMAGE_MAX_DIMENSION', 1920),
    'image_thumbnail_dimension' => (int) env('MEDIA_IMAGE_THUMBNAIL_DIMENSION', 480),

    // Limit video encoding to one codec thread by default on small VMs.
    'video_crf' => (int) env('MEDIA_VIDEO_CRF', 27),
    'video_preset' => env('MEDIA_VIDEO_PRESET', 'faster'),
    'video_threads' => (int) env('MEDIA_VIDEO_THREADS', 1),
    'video_audio_bitrate' => env('MEDIA_VIDEO_AUDIO_BITRATE', '96k'),
    'video_max_dimension' => (int) env('MEDIA_VIDEO_MAX_DIMENSION', 1920),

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

    // Longer than the media worker timeout (540s), shorter than retry_after (720s).
    'processing_lease_seconds' => (int) env(
        'MEDIA_PROCESSING_LEASE_SECONDS',
        660
    ),

    // Bounds repeated recovery dispatches across newly-created queue jobs.
    'max_processing_attempts' => (int) env(
        'MEDIA_MAX_PROCESSING_ATTEMPTS',
        3
    ),

    // Avoid expiring a reservation while a slow upload request is still completing.
    'reservation_expiry_grace_minutes' => (int) env(
        'MEDIA_RESERVATION_EXPIRY_GRACE_MINUTES',
        15
    ),
];
