<?php
declare(strict_types=1);
namespace App\Bale;

use App\Bot\Update;
use App\Bot\UpdateHandler;
use App\Support\Logger;

final class UpdateRouter
{
    public function __construct(private readonly UpdateHandler $handler, private readonly Logger $logger) {}

    public function dispatch(array $update): void
    {
        $typed = Update::fromArray($update);
        $this->logger->info('Dispatching update', ['update_id' => $typed->id, 'type' => $typed->type()]);
        $this->handler->handle($typed);
    }
}
