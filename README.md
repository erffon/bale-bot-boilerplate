# Bale Bot Boilerplate

A small, dependency-light PHP 8.1+ foundation for Bale Messenger bots. It uses Bale's HTTPS Bot API, PDO/MySQL with `utf8mb4`, a fast webhook queue, an optional cron polling script, and an extensible raw-method API client. PHP extensions required: `pdo_mysql`, `curl`, and `json` (included in normal PHP builds). No Composer install or resident worker is required.

For a complete build-and-deploy walkthrough, read the [developer guide](docs/developer-guide.md).

## Quick start

1. Create a MySQL database and user with least-privilege access. Import `database/schema.sql` using phpMyAdmin or `mysql`.
2. Edit `config.php` on the server, setting `BALE_BOT_TOKEN`, database fields, and a long random `BALE_WEBHOOK_SECRET`. Environment variables override defaults; direct values in this file work on shared hosting. Keep the file outside a public document root where possible.
3. Upload the repository and point the domain document root to `public/`. If the host cannot change document roots, deny web access to `src/`, `core/`, `database/`, `storage/`, `config.php`, and `bootstrap.php` with server rules.
4. Configure Bale to send updates to `https://example.com/webhook.php?secret=YOUR_RANDOM_SECRET` using Bale's `setWebhook` method (the URL must use HTTPS). Bale's documented webhook setup accepts a URL; this template validates its query secret itself.
5. Schedule `php /path/to/project/cron/dispatch.php` through hosting cron to process webhook updates. The starter feature replies to `/start` with a greeting. Add bot behavior under `src/<feature>/main.php`; the core dispatches updates to feature handlers. If cron is unavailable, set `WEBHOOK_DISPATCH_INLINE=true` and accept longer request times.

## Local development

Run PHP's built-in server with `php -S 127.0.0.1:8080 -t public`, configure a public HTTPS tunnel to that endpoint, then register the tunnel URL as the webhook. Do not expose a development bot token in shared logs or screenshots. For a local smoke check, POST representative JSON and dispatch the queue:

```sh
curl -X POST -H 'Content-Type: application/json' \
  --data '{"update_id":42,"message":{"message_id":1,"chat":{"id":123,"type":"private"},"from":{"id":123},"text":"hello"}}' \
  'https://your-tunnel.example/webhook.php?secret=YOUR_RANDOM_SECRET'
php cron/dispatch.php
```

This requires a reachable database and may send a real bot response.

To use polling instead, disable the webhook with Bale's `deleteWebhook`, set `BALE_POLLING_ENABLED=true`, and schedule `php /path/to/project/cron/poll.php` from hosting cron. It uses a non-blocking local lock, advances the Bale `offset`, stores updates, and dispatches a bounded batch. Webhook and polling modes should not run simultaneously.

## Clone and extend

Copy this repository for each bot, use a separate database and token, and set new secrets before deployment. Keep `src/` for feature code: it starts with `core.php` and `example/`, and developers add one directory with a `main.php` handler per feature. The framework internals live in root `core/`; the root autoloader checks framework classes there, then feature classes in `src/`. `UpdateContext` provides common parsed fields while preserving the raw update, and `BotRuntime` shares the bot client and repositories with handlers. `App\Bale\Bot::call()` exposes any documented Bale method without a transport change. Add ergonomic wrappers in `core/Bale/Bot.php` when useful. The client uses JSON for ordinary calls and multipart for local file uploads. Consult Bale's [official Bot API docs](https://docs.bale.ai/) before relying on method availability or optional fields; Bale can differ from Telegram. Unknown update fields remain available in the raw payload.

## Operations and security

Updates are inserted under a unique `update_id` and claimed with a brief database lease; `user_states` updates use transactions and row locks per scope. Failed updates retry up to `UPDATE_MAX_ATTEMPTS`, then enter `failed` status. Logs are structured JSON in `storage/logs/`, rotated by size with a bounded number of retained files, and credentials are redacted by key. Request spacing is per PHP process; Bale `retry_after` is honored, but concurrent outbound workers should remain within the bot's API quota. Configure web access denial for logs and database files. Keep user-facing errors generic; never return stack traces or raw database/API errors. Review [`docs/agent/`](docs/agent/structure.md) before changing architecture.
