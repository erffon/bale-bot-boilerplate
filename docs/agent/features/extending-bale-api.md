# Extending the Bale API Surface

Before adding a feature, check Bale's official documentation for the method name, supported fields, payload encoding, result shape, and known differences from Telegram. Add a small wrapper to `App\Bale\Bot` when useful; otherwise call the generic method. Multipart uploads use `$files` keyed by the Bale parameter name. Keep the API response open-ended and preserve unknown update fields.

Add corresponding routing only when the bot needs to act on a new update. Do not rewrite the HTTP transport for a new endpoint. Keep public methods typed, parameters in Bale's snake_case form, SQL parameterized, logs redacted, and shared-hosting requirements intact. Document any API behavior assumption and update `README.md` when setup or operations change.

## Change Rules

Follow SOLID boundaries: transport stays in `ApiClient`, Bale convenience methods in `Bot`, and bot behavior in handlers. Reuse existing JSON/multipart logic (DRY), use small typed wrappers, and preserve generic method support and unknown fields. Changes must work without Composer or a resident process.
