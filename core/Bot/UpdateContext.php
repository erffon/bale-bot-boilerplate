<?php
declare(strict_types=1);

namespace App\Bot;

/**
 * A small, read-only view of the fields bot features commonly need from an update.
 * Create one context per update and pass it to every feature that may handle it.
 */
final class UpdateContext
{
    private function __construct(
        public readonly int $updateId,
        public readonly string $type,
        public readonly int|string|null $messageId,
        public readonly int|string|null $chatId,
        public readonly int|string|null $userId,
        public readonly ?string $username,
        public readonly ?string $firstName,
        public readonly ?string $text,
        public readonly ?string $caption,
        public readonly ?string $command,
        public readonly int|string|null $messageThreadId,
        public readonly ?string $callbackQueryId,
        public readonly ?string $callbackData,
        public readonly ?string $inlineMessageId,
        public readonly array $data,
        public readonly array $rawUpdate,
    ) {}

    public static function fromUpdate(Update $update): self
    {
        $type = $update->type();
        $data = $update->data();
        $message = $type === 'callback_query'
            ? (is_array($data['message'] ?? null) ? $data['message'] : [])
            : $data;
        $sender = is_array($data['from'] ?? null)
            ? $data['from']
            : (is_array($message['from'] ?? null) ? $message['from'] : []);
        $chat = is_array($message['chat'] ?? null) ? $message['chat'] : [];
        $text = is_string($data['text'] ?? null) ? $data['text'] : null;

        return new self(
            updateId: $update->id,
            type: $type,
            messageId: self::identifier($message['message_id'] ?? null),
            chatId: self::identifier($chat['id'] ?? null),
            userId: self::identifier($sender['id'] ?? null),
            username: self::stringValue($sender['username'] ?? null),
            firstName: self::stringValue($sender['first_name'] ?? null),
            text: $text,
            caption: self::stringValue($data['caption'] ?? null),
            command: self::commandFromText($text),
            messageThreadId: self::identifier($message['message_thread_id'] ?? null),
            callbackQueryId: self::stringValue($data['id'] ?? null),
            callbackData: self::stringValue($data['data'] ?? null),
            inlineMessageId: self::stringValue($data['inline_message_id'] ?? null),
            data: $data,
            rawUpdate: $update->payload,
        );
    }

    private static function identifier(mixed $value): int|string|null
    {
        return is_int($value) || is_string($value) ? $value : null;
    }

    private static function stringValue(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private static function commandFromText(?string $text): ?string
    {
        if ($text === null || preg_match('~^/([A-Za-z0-9_]+)(?:@\w+)?(?:\s|$)~u', trim($text), $matches) !== 1) {
            return null;
        }

        return '/' . strtolower($matches[1]);
    }
}
