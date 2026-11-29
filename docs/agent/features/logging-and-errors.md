# Logging and Errors

`App\Support\Logger` emits JSON lines with UTC timestamps and level filtering, locks append writes, rotates at a configured size, and redacts context keys that look like secrets. Use `info` for lifecycle/method names, `warning` for malformed or unsupported input and recoverable anomalies, and `error` for failures. Never log tokens, credentials, full payloads, raw API bodies, or message text.

The global exception handler logs a safe summary and returns a generic HTTP error. Keep detailed diagnostics private and do not expose stack traces, SQL messages, local paths, or user data to a chat. For a multi-process production system, prefer hosting-managed log rotation or a centralized sink; retain bounded disk usage and permissions.

## Change Rules

Log structured facts rather than raw payloads. Centralize redaction (DRY), assign levels consistently, and keep logging failures from breaking bot responses. Error paths must not reveal implementation details to users; never add secrets or PII to context.
