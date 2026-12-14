<?php
declare(strict_types=1);
namespace App\Bot;

final class Update
{
    public function __construct(public readonly int $id, public readonly array $payload) {}

    public static function fromArray(array $payload): self
    {
        if (!isset($payload['update_id']) || !is_int($payload['update_id']) || $payload['update_id'] < 0) {
            throw new \InvalidArgumentException('Malformed Bale update: a non-negative integer update_id is required.');
        }
        return new self($payload['update_id'], $payload);
    }

    public function type(): string
    {
        foreach (['message', 'edited_message', 'callback_query', 'pre_checkout_query', 'channel_post', 'edited_channel_post'] as $key) {
            if (array_key_exists($key, $this->payload)) return $key;
        }
        foreach ($this->payload as $key => $_) {
            if ($key !== 'update_id') return (string) $key;
        }
        return 'unknown';
    }

    public function data(): array
    {
        $value = $this->payload[$this->type()] ?? [];
        return is_array($value) ? $value : [];
    }
}
