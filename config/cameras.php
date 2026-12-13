<?php

return [
    'offline_threshold' => (int) env('CAMERA_OFFLINE_THRESHOLD', 3),
    'ping_attempts' => (int) env('CAMERA_PING_ATTEMPTS', 3),
    'ping_retry_delay_ms' => (int) env('CAMERA_PING_RETRY_DELAY_MS', 300),
    'schedule_minutes' => (int) env('CAMERA_HEALTH_SCHEDULE_MINUTES', 5),
    'offline_check_seconds' => (int) env('CAMERA_OFFLINE_CHECK_SECONDS', 25),
    'vendor_103_base' => rtrim((string) env('CAMERA_VENDOR_103_BASE', 'http://103.222.254.180:2881'), '/'),
    'vendor_keepalive_seconds' => (int) env('CAMERA_VENDOR_KEEPALIVE_SECONDS', 5),
];
