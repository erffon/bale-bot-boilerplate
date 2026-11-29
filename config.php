<?php
declare(strict_types=1);

/**
 * Single application configuration. Environment variables override defaults;
 * on shared hosting, set credentials directly here and keep this file private.
 */
$env = static function (string $key, mixed $default = null): mixed {
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
};

$platform = 'bale'; // This project intentionally targets Bale Messenger only.
$apiBaseUrl = rtrim((string) $env('BALE_API_BASE_URL', 'https://tapi.bale.ai/bot'), '/') . '/';
$apiUrl = parse_url($apiBaseUrl);
if ($platform !== 'bale' || !is_array($apiUrl) || ($apiUrl['scheme'] ?? '') !== 'https' || ($apiUrl['host'] ?? '') !== 'tapi.bale.ai' || rtrim((string) ($apiUrl['path'] ?? ''), '/') !== '/bot' || isset($apiUrl['user']) || isset($apiUrl['pass']) || isset($apiUrl['query']) || isset($apiUrl['fragment']) || (isset($apiUrl['port']) && $apiUrl['port'] !== 443)) {
    throw new RuntimeException('Configure the HTTPS Bale Bot API host only.');
}

return [
    'platform' => $platform,
    'api' => [
        // Bale Bot API: https://tapi.bale.ai/bot<TOKEN>/<METHOD>
        'base_url' => $apiBaseUrl,
        'token' => (string) $env('BALE_BOT_TOKEN', ''),
        'connect_timeout' => (int) $env('HTTP_CONNECT_TIMEOUT', 5),
        'timeout' => (int) $env('HTTP_TIMEOUT', 20),
        'max_retries' => (int) $env('HTTP_MAX_RETRIES', 2),
        'retry_delay_ms' => (int) $env('HTTP_RETRY_DELAY_MS', 250),
        'requests_per_second' => (int) $env('BALE_REQUESTS_PER_SECOND', 20),
        'max_upload_bytes' => (int) $env('BALE_MAX_UPLOAD_BYTES', 52428800),
        'max_download_bytes' => (int) $env('BALE_MAX_DOWNLOAD_BYTES', 20971520),
    ],
    'webhook' => [
        'secret' => (string) $env('BALE_WEBHOOK_SECRET', ''),
        'max_body_bytes' => (int) $env('WEBHOOK_MAX_BODY_BYTES', 1048576),
        // Fast queue ingestion by default; set true only for small inline bots.
        'dispatch_inline' => filter_var($env('WEBHOOK_DISPATCH_INLINE', false), FILTER_VALIDATE_BOOL),
    ],
    'polling' => ['enabled' => filter_var($env('BALE_POLLING_ENABLED', false), FILTER_VALIDATE_BOOL), 'limit' => 50, 'timeout' => 0],
    'queue' => ['batch_size' => (int) $env('UPDATE_BATCH_SIZE', 50), 'max_attempts' => (int) $env('UPDATE_MAX_ATTEMPTS', 8)],
    'database' => [
        'dsn' => (string) $env('DB_DSN', ''), // Example: mysql:host=localhost;dbname=bale_bot;charset=utf8mb4
        'host' => (string) $env('DB_HOST', '127.0.0.1'),
        'port' => (int) $env('DB_PORT', 3306),
        'name' => (string) $env('DB_NAME', 'bale_bot'),
        'username' => (string) $env('DB_USER', 'bale_bot'),
        'password' => (string) $env('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
    'logging' => ['level' => (string) $env('LOG_LEVEL', 'info'), 'file' => __DIR__ . '/storage/logs/app.log', 'max_bytes' => 5242880, 'max_rotated_files' => 5],
];
