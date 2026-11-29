# Messaging and Media

`App\Bale\Bot` wraps text messaging, edit/delete, chat actions, common media, stickers, callbacks, and file lookup/download. Markups and newer options pass through as Bale-shaped arrays in the options argument. Use Bale `file_id` values for repeat sends; pass local paths through the `$files` argument for multipart uploads.

Follow Bale's current docs for required fields, limits, and method support. Keep convenience methods thin and delegate all networking to `ApiClient`. Validate local file readability and size before upload; write downloads to private storage using a generated destination name. Never expose file system paths or user-supplied URLs as trusted input. Add new media types as wrappers over the same transport, not duplicate cURL logic.

## Change Rules

Keep wrappers focused and avoid duplicating transport code (DRY). Use typed arguments and Bale parameter names, leave optional features in option arrays, and preserve the generic call path (open-closed design). Do not log file contents, user text, or tokens.
