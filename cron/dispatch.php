<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/bootstrap.php';

$batchSize = max(1, min(500, $config['queue']['batch_size']));
foreach ($updates->pending($batchSize) as $row) {
    $id = (int) $row['update_id'];
    if (!$updates->claim($id)) continue;
    try {
        $payload = json_decode((string) $row['payload'], true, 512, JSON_THROW_ON_ERROR);
        $handler->handle(App\Bot\Update::fromArray($payload));
        $updates->complete($id);
    } catch (Throwable $e) {
        $updates->fail($id, get_class($e), $config['queue']['max_attempts']);
        $logger->error('Queued update processing failed', ['update_id' => $id, 'exception' => get_class($e)]);
    }
}
