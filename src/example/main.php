<?php
declare(strict_types=1);

use App\Bot\UpdateContext;
use App\Bot\BotRuntime;

// Keep this feature's message handling here. Return false for updates this
// feature does not handle so another feature can try them.
return static function (UpdateContext $update, BotRuntime $runtime): bool {
    if ($update->type !== 'message' || $update->chatId === null || $update->command !== '/start') {
        return false;
    }

    $options = $update->messageThreadId === null
        ? []
        : ['message_thread_id' => $update->messageThreadId];

    // Bale usernames are optional; use the first name or a friendly fallback.
    $name = trim($update->username ?? '');
    if ($name === '') {
        $name = trim($update->firstName ?? '');
    }
    if ($name === '') {
        $name = 'there';
    }

    $runtime->bot->sendMessage($update->chatId, 'Hello ' . $name, $options);
    return true;
};

/*
 * Line-by-line guide:
 * 1. `strict_types` makes PHP check scalar types more carefully in this file.
 * 2. The `use` lines let this feature refer to the update data and shared bot services by short names.
 * 3. The returned function is the handler that Core calls for each incoming update.
 * 4. `$update` contains parsed update fields; `$runtime` provides shared services such as the Bale client.
 * 5. The first `if` skips anything that is not a `/start` message with a known chat, so another feature can handle it.
 * 6. `$options` keeps replies inside the incoming message's topic when it has a topic ID.
 * 7. `$name` first uses the sender's Bale username. If it is missing or blank, the first name is used instead.
 * 8. If both names are missing or blank, `there` gives the greeting a safe fallback.
 * 9. `sendMessage()` sends `Hello <name>` to the incoming chat, with the topic option when needed.
 * 10. Returning `true` tells Core that this feature handled the update and stops further feature dispatch.
 */
