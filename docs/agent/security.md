# Security and Secret Protection

- Never hardcode Bale bot tokens, webhook secrets, or database credentials in source, examples containing real values, prompts, commits, screenshots, or logs. `config.php` supports environment overrides; on shared hosting, direct secrets are acceptable only in a private non-public file with restrictive permissions.
- Do not commit `.env`, `config.local.php`, real configuration exports, database dumps, or runtime logs. Keep the `.gitignore` protection intact. `.env.example` contains blank placeholders and is a reference only; PHP does not load it automatically.
- Use HTTPS for Bale API calls and webhook delivery. This boilerplate authenticates the webhook with a constant-time comparison of a secret query parameter because Bale's documented `setWebhook` signature here exposes a URL field. Use an unguessable secret, redact it from access logs where possible, and rotate it if exposed.
- Set the web document root to `public/`. If impossible, add deny rules for `config.php`, `bootstrap.php`, `src/`, `core/`, `database/`, `storage/`, and hidden files. Do not put uploaded user files in a publicly executable directory.
- Use PDO prepared statements for every SQL value. Do not interpolate user input into SQL identifiers or query strings. Keep DB users least-privileged and use `utf8mb4`.
- Treat messages, usernames, IDs, file paths, and logs as sensitive user data. Persist only what the bot needs; define retention and deletion policies for production. Avoid logging message bodies or full update JSON.
- Return generic HTTP and bot errors. Internal diagnostics may record exception class and safe context, but never emit stack traces, SQL errors, raw API bodies, tokens, credentials, local absolute paths, or PII to users. Redact secrets before adding any new log context.
- Treat file IDs and uploaded paths as untrusted. Validate paths, enforce size limits, and never fetch arbitrary user-provided URLs from the server without an allowlist.
