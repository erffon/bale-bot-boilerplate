<?php
declare(strict_types=1);

namespace App\Bot;

use App\Bale\Bot;
use App\Database\ProfileRepository;
use App\Database\StateRepository;
use App\Support\Logger;
use App\Support\Text;

final class UpdateHandler
{
    public function __construct(
        private readonly Bot $bot,
        private readonly StateRepository $states,
        private readonly ProfileRepository $profiles,
        private readonly Logger $logger,
    ) {}

    public function handle(Update $update): void
    {
        $type = $update->type();
        $data = $update->data();
        $this->logger->info('Incoming Bale update', ['update_id' => $update->id, 'type' => $type]);

        if ($type === 'callback_query' && isset($data['id'])) {
            $this->bot->answerCallbackQuery((string) $data['id']);
            return;
        }

        if ($type !== 'message') {
            $this->logger->warning('No application handler for update type', ['update_id' => $update->id, 'type' => $type]);
            return;
        }

        $this->profiles->saveMessageActors($data);
        $this->profiles->recordConversation($update->id, $type, $data);

        if (!isset($data['chat']['id'])) {
            $this->logger->warning('Message is missing its chat identifier', ['update_id' => $update->id]);
            return;
        }

        if (!isset($data['text']) || !is_string($data['text'])) {
            $this->logger->warning('Starter handler skipped a non-text message', ['update_id' => $update->id]);
            return;
        }

        $chatId = $data['chat']['id'];
        $this->bot->sendMessage($chatId, 'Received: ' . Text::truncate($data['text'], 300));
        $this->states->updateAtomically('chat:' . (string) $chatId, static function (array $state) use ($update): array {
            $state['last_update_id'] = max((int) ($state['last_update_id'] ?? 0), $update->id);
            return $state;
        });
    }
}
