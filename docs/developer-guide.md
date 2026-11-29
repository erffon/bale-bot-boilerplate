# Developer guide: build a Bale bot

This guide takes a developer from a fresh copy of this repository to a deployed Bale bot. The project is deliberately small: PHP handles the webhook or cron run, MySQL holds durable work and state, and Bale provides the Bot API. There is no Composer install, Docker service, or long-running worker requirement.

## 1. Create a Bale bot

Create a bot with Bale's BotFather (`@botfather` in Bale) and keep the issued token private. Consult the [Bale Bot API documentation](https://docs.bale.ai/) when configuring the bot and before implementing a new API feature.

## 2. Prepare the project

1. Copy this boilerplate into a new project directory.
2. Create a dedicated MySQL database and database user.
3. Import `database/schema.sql` using phpMyAdmin, a hosting control panel, or MySQL CLI.
4. Ensure PHP 8.1 or newer provides `curl`, `json`, and `pdo_mysql`.
5. Configure `config.php`. Environment variables override its defaults. On shared hosting, filling in the defaults directly is supported; store the file outside the public web root whenever the host permits it.

Required configuration values:

| Setting | Purpose |
| --- | --- |
| `BALE_BOT_TOKEN` | Token supplied by Bale BotFather. |
| `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASSWORD` | Dedicated MySQL connection details. |
| `BALE_WEBHOOK_SECRET` | Long random value used in the webhook URL. |
| `WEBHOOK_DISPATCH_INLINE` | `false` queues updates for cron; `true` processes a small bot inside the webhook request. |

`platform` is intentionally fixed to `bale`. The API host is also validated as `https://tapi.bale.ai` so this code cannot silently be pointed at a Telegram-compatible but different platform.

## 3. Deploy and receive updates

Point the site document root to `public/`, making the endpoint:

```text
https://bot.example.com/webhook.php?secret=YOUR_URL_ENCODED_SECRET
```

Register that HTTPS URL using Bale's `setWebhook` API method. The secret is a query parameter because Bale's documented webhook method configures a URL. Do not add that complete URL to source control, logs, screenshots, or support tickets.

The normal shared-hosting configuration uses a quick webhook and a cron worker:

```text
* * * * * /path/to/php /path/to/project/cron/dispatch.php
```

Choose a schedule your host permits. `dispatch.php` claims a bounded group of persisted updates and may safely overlap with another cron invocation because claims use a MySQL lease. If cron is unavailable, set `WEBHOOK_DISPATCH_INLINE=true`; this is suitable for small, quick handlers only.

For polling development or hosts where a webhook cannot be exposed, delete the configured webhook in Bale, set `BALE_POLLING_ENABLED=true`, and schedule `cron/poll.php`. Do not use webhook delivery and polling at the same time.

## 4. Add bot behavior

Start in `src/Bot/UpdateHandler.php`. `handle()` receives an `Update` containing its unique ID, type, and full raw Bale payload. Read optional fields defensively because a Bale update can be a message, edited message, callback, payment update, or a future update type.

Example text command handler:

```php
if ($type === 'message' && isset($data['chat']['id'], $data['text'])) {
    $chatId = $data['chat']['id'];
    $text = trim($data['text']);

    if ($text === '/start') {
        $this->bot->sendMessage($chatId, 'سلام! خوش آمدید.');
        return;
    }

    $this->bot->sendMessage($chatId, 'دستور را متوجه نشدم.');
}
```

For a real application, keep `UpdateHandler` as a thin dispatcher and move commands, services, and validation into focused classes under `src/`. Do not place credentials, business rules, or database SQL in the API client.

## 5. Send messages, keyboards, media, and callbacks

`App\Bale\Bot` provides convenient methods for the common API calls:

```php
// Reply to an incoming message.
$this->bot->reply($chatId, $messageId, 'Received.');

// Send an inline keyboard. Bale's documented reply_markup fields are passed through.
$this->bot->sendMessage($chatId, 'Choose:', [
    'reply_markup' => [
        'inline_keyboard' => [[
            ['text' => 'Confirm', 'callback_data' => 'confirm'],
        ]],
    ],
]);

// Answer a callback promptly.
$this->bot->answerCallbackQuery($callbackId, ['text' => 'Saved']);

// Reuse a Bale file ID or upload a local file.
$this->bot->sendPhoto($chatId, $photoFileId);
$this->bot->upload('sendPhoto', ['chat_id' => $chatId], 'photo', __DIR__ . '/../../private/banner.jpg');
```

Use `sendDocument`, `sendAudio`, `sendVideo`, `sendSticker`, `sendAnimation`, `sendVoice`, `sendLocation`, `editMessageText`, `editReplyMarkup`, `deleteMessage`, and `sendChatAction` in the same way. Use `getFile()` then `downloadFile()` only with a controlled destination outside the web root.

When Bale adds a method before this facade has a wrapper, use the generic method and then add a small typed wrapper once the application needs it repeatedly:

```php
$result = $this->bot->call('someBaleMethod', ['chat_id' => $chatId]);
```

## 6. Persist state safely

`StateRepository` keeps small JSON state records by a stable scope key. Use `updateAtomically()` when the new state depends on the old value:

```php
$this->states->updateAtomically('chat:' . $chatId, static function (array $state): array {
    $state['step'] = 'awaiting_phone';
    return $state;
});
```

The incoming update queue is the idempotency boundary: `updates.update_id` is unique, duplicate webhook deliveries are retained once, and only one worker claims an update lease. Handle outbound side effects so retrying an update is safe. Avoid sending an external message while a state transaction is open.

## 7. Validate before deployment

Run syntax checks from the project directory:

```text
php -l bootstrap.php
php -l public/webhook.php
php -l src/Bot/UpdateHandler.php
```

For a local smoke test, use a development database and token, run PHP's built-in server against `public/`, expose it through an HTTPS tunnel, register that tunnel as the Bale webhook, send `/start`, and inspect `storage/logs/app.log`. Do not commit test tokens, captured payloads, or production logs.

## 8. Production checklist

- Import the schema before registering the webhook.
- Expose only `public/`; prevent HTTP access to `config.php`, `src/`, `database/`, and `storage/`.
- Use HTTPS and a separate token/database for each bot.
- Configure a cron job when inline dispatch is disabled.
- Monitor failed rows in `updates` and structured logs in `storage/logs/`.
- Keep database retention and user-data deletion policies appropriate for the bot.
- Read [`docs/agent/security.md`](agent/security.md) before adding uploads, admin features, payments, or integrations.
