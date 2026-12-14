<?php
declare(strict_types=1);

namespace App\Bot;

use App\Bale\Bot;
use App\Database\ProfileRepository;
use App\Database\StateRepository;
use App\Support\Logger;

final class UpdateHandler
{
    public function __construct(
        private readonly Bot $bot,
        private readonly StateRepository $states,
        private readonly ProfileRepository $profiles,
        private readonly Logger $logger,
        private readonly Core $core,
    ) {}

    public function handle(Update $update): void
    {
        $context = UpdateContext::fromUpdate($update);
        $data = $context->data;
        $this->logger->info('Incoming Bale update', ['update_id' => $context->updateId, 'type' => $context->type]);

        if ($context->type === 'message') {
            $this->profiles->saveMessageActors($data);
            $this->profiles->recordConversation($context->updateId, $context->type, $data);
        }

        $handled = $this->core->dispatch($context);
        if (!$handled) {
            // Keep Bale's callback spinner from hanging when no feature claims it.
            if ($context->type === 'callback_query' && $context->callbackQueryId !== null) {
                $this->bot->answerCallbackQuery($context->callbackQueryId);
            }
            $this->logger->warning('No feature handled update', ['update_id' => $context->updateId, 'type' => $context->type]);
            return;
        }

        if ($context->type !== 'message' || $context->chatId === null || $context->text === null) {
            return;
        }

        $this->states->updateAtomically('chat:' . (string) $context->chatId, static function (array $state) use ($context): array {
            $state['last_update_id'] = max((int) ($state['last_update_id'] ?? 0), $context->updateId);
            return $state;
        });
    }
}
