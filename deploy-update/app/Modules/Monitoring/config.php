<?php

return [
    'batch_size' => (int) env('MONITORING_BATCH_SIZE', 100),
    'max_seconds' => (int) env('MONITORING_MAX_SECONDS', 45),
    'php_cli' => env('MONITORING_PHP_CLI'),
    'info_contact' => env('MONITORING_INFO_CONTACT'),
    'http' => [
        'connect_timeout' => (int) env('MONITORING_CONNECT_TIMEOUT', 3),
        'concurrency' => (int) env('MONITORING_HTTP_CONCURRENCY', 4),
        'hostname_concurrency' => (int) env('MONITORING_HTTP_HOST_CONCURRENCY', 1),
        'hostname_gap_ms' => (int) env('MONITORING_HTTP_HOST_GAP_MS', 500),
        'endpoint_concurrency' => (int) env('MONITORING_HTTP_IP_CONCURRENCY', 2),
        'endpoint_gap_ms' => (int) env('MONITORING_HTTP_IP_GAP_MS', 100),
        'busy_retry_seconds' => (int) env('MONITORING_HTTP_BUSY_RETRY_SECONDS', 5),
        'confirmation_jitter_seconds' => (int) env('MONITORING_HTTP_CONFIRMATION_JITTER_SECONDS', 15),
        'max_retry_after_seconds' => (int) env('MONITORING_HTTP_MAX_RETRY_AFTER_SECONDS', 86400),
        'fallback_429_seconds' => (int) env('MONITORING_HTTP_429_BACKOFF_SECONDS', 30),
    ],
];
