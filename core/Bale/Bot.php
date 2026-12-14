<?php
declare(strict_types=1);
namespace App\Bale;

final class Bot
{
    public function __construct(private readonly ApiClient $api) {}
    public function call(string $method, array $parameters = [], array $files = []): mixed { return $this->api->call($method, $parameters, $files); }
    public function sendMessage(int|string $chatId, string $text, array $options = []): mixed { return $this->call('sendMessage', ['chat_id' => $chatId, 'text' => $text] + $options); }
    public function editMessageText(int|string $chatId, int $messageId, string $text, array $options = []): mixed { return $this->call('editMessageText', ['chat_id' => $chatId, 'message_id' => $messageId, 'text' => $text] + $options); }
    public function editMessageCaption(int|string $chatId, int $messageId, array $options = []): mixed { return $this->call('editMessageCaption', ['chat_id' => $chatId, 'message_id' => $messageId] + $options); }
    public function deleteMessage(int|string $chatId, int $messageId): mixed { return $this->call('deleteMessage', ['chat_id' => $chatId, 'message_id' => $messageId]); }
    public function sendChatAction(int|string $chatId, string $action): mixed { return $this->call('sendChatAction', ['chat_id' => $chatId, 'action' => $action]); }
    public function sendPhoto(int|string $chatId, string $photo, array $options = [], array $files = []): mixed { return $this->call('sendPhoto', ['chat_id' => $chatId, 'photo' => $photo] + $options, $files); }
    public function sendDocument(int|string $chatId, string $document, array $options = [], array $files = []): mixed { return $this->call('sendDocument', ['chat_id' => $chatId, 'document' => $document] + $options, $files); }
    public function sendAudio(int|string $chatId, string $audio, array $options = [], array $files = []): mixed { return $this->call('sendAudio', ['chat_id' => $chatId, 'audio' => $audio] + $options, $files); }
    public function sendVideo(int|string $chatId, string $video, array $options = [], array $files = []): mixed { return $this->call('sendVideo', ['chat_id' => $chatId, 'video' => $video] + $options, $files); }
    public function answerCallbackQuery(string $id, array $options = []): mixed { return $this->call('answerCallbackQuery', ['callback_query_id' => $id] + $options); }
    public function getFile(string $fileId): array { return (array) $this->call('getFile', ['file_id' => $fileId]); }
    public function downloadFile(string $filePath, string $destination): void { $this->api->downloadFile($filePath, $destination); }
    public function sendSticker(int|string $chatId, string $sticker, array $options = [], array $files = []): mixed { return $this->call('sendSticker', ['chat_id' => $chatId, 'sticker' => $sticker] + $options, $files); }
    public function reply(int|string $chatId, int $messageId, string $text, array $options = []): mixed { return $this->sendMessage($chatId, $text, ['reply_to_message_id' => $messageId] + $options); }
    public function editReplyMarkup(int|string $chatId, int $messageId, array $markup): mixed { return $this->call('editMessageReplyMarkup', ['chat_id' => $chatId, 'message_id' => $messageId, 'reply_markup' => $markup]); }
    public function sendAnimation(int|string $chatId, string $animation, array $options = [], array $files = []): mixed { return $this->call('sendAnimation', ['chat_id' => $chatId, 'animation' => $animation] + $options, $files); }
    public function sendVoice(int|string $chatId, string $voice, array $options = [], array $files = []): mixed { return $this->call('sendVoice', ['chat_id' => $chatId, 'voice' => $voice] + $options, $files); }
    public function sendMediaGroup(int|string $chatId, array $media, array $options = []): mixed { return $this->call('sendMediaGroup', ['chat_id' => $chatId, 'media' => $media] + $options); }
    public function sendLocation(int|string $chatId, float $latitude, float $longitude, array $options = []): mixed { return $this->call('sendLocation', ['chat_id' => $chatId, 'latitude' => $latitude, 'longitude' => $longitude] + $options); }
    public function upload(string $method, array $parameters, string $field, string $path): mixed { return $this->api->upload($method, $parameters, $field, $path); }
    public function sendPhotoFile(int|string $chatId, string $path, array $options = []): mixed { return $this->upload('sendPhoto', ['chat_id' => $chatId] + $options, 'photo', $path); }
    public function sendDocumentFile(int|string $chatId, string $path, array $options = []): mixed { return $this->upload('sendDocument', ['chat_id' => $chatId] + $options, 'document', $path); }
    public function sendAudioFile(int|string $chatId, string $path, array $options = []): mixed { return $this->upload('sendAudio', ['chat_id' => $chatId] + $options, 'audio', $path); }
    public function sendVideoFile(int|string $chatId, string $path, array $options = []): mixed { return $this->upload('sendVideo', ['chat_id' => $chatId] + $options, 'video', $path); }
    public function sendStickerFile(int|string $chatId, string $path, array $options = []): mixed { return $this->upload('sendSticker', ['chat_id' => $chatId] + $options, 'sticker', $path); }
}
