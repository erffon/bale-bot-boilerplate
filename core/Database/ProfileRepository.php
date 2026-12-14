<?php
declare(strict_types=1);

namespace App\Database;

use PDO;

final class ProfileRepository
{
    public function __construct(private readonly PDO $db) {}

    public function saveMessageActors(array $message): void
    {
        if (isset($message['from']) && is_array($message['from'])) $this->saveUser($message['from']);
        if (isset($message['chat']) && is_array($message['chat'])) $this->saveChat($message['chat']);
    }

    public function recordConversation(int $updateId, string $eventType, array $message): void
    {
        if (!isset($message['chat']['id'])) return;
        $statement = $this->db->prepare('INSERT IGNORE INTO conversations (chat_id, user_id, update_id, event_type, created_at) VALUES (:chat_id, :user_id, :update_id, :event_type, UTC_TIMESTAMP())');
        $statement->execute(['chat_id' => (string) $message['chat']['id'], 'user_id' => isset($message['from']['id']) ? (string) $message['from']['id'] : null, 'update_id' => $updateId, 'event_type' => $eventType]);
    }

    private function saveUser(array $user): void
    {
        if (!isset($user['id'])) return;
        $statement = $this->db->prepare('INSERT INTO users (user_id, username, first_name, last_name, language_code, is_bot, created_at, updated_at) VALUES (:id, :username, :first_name, :last_name, :language_code, :is_bot, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE username = VALUES(username), first_name = VALUES(first_name), last_name = VALUES(last_name), language_code = VALUES(language_code), is_bot = VALUES(is_bot), updated_at = UTC_TIMESTAMP()');
        $statement->execute(['id' => (string) $user['id'], 'username' => $user['username'] ?? null, 'first_name' => $user['first_name'] ?? null, 'last_name' => $user['last_name'] ?? null, 'language_code' => $user['language_code'] ?? null, 'is_bot' => !empty($user['is_bot']) ? 1 : 0]);
    }

    private function saveChat(array $chat): void
    {
        if (!isset($chat['id'], $chat['type'])) return;
        $statement = $this->db->prepare('INSERT INTO chats (chat_id, type, title, username, created_at, updated_at) VALUES (:id, :type, :title, :username, UTC_TIMESTAMP(), UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE type = VALUES(type), title = VALUES(title), username = VALUES(username), updated_at = UTC_TIMESTAMP()');
        $statement->execute(['id' => (string) $chat['id'], 'type' => (string) $chat['type'], 'title' => $chat['title'] ?? null, 'username' => $chat['username'] ?? null]);
    }
}
