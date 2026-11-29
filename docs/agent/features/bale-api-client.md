# Bale API Client

`App\Bale\ApiClient` owns all HTTP transport: it builds `https://tapi.bale.ai/bot<TOKEN>/<METHOD>`, sends JSON for ordinary requests and multipart form data for local file uploads, validates Bale's JSON `ok` envelope, and applies bounded retry behavior. `Bot` is the ergonomic facade.

Use the generic `Bot::call($method, $parameters, $files)` for new Bale methods. Add small typed wrappers only when they improve clarity. Check [official Bale docs](https://docs.bale.ai/) for the method's exact field names and availability. Never log request bodies, tokens, or full response bodies. Do not disable TLS checks. Avoid retrying non-transient API errors; keep retries bounded and honor `retry_after`.

Keep transport independent from update routing and application behavior. Return decoded `result` as-is so future fields remain usable. Model only stable fields needed by the application; do not reject unknown response keys.

## Change Rules

Keep one transport implementation (DRY), methods small and single-purpose, and dependencies directed toward the client abstraction (SOLID). Preserve Bale's exact snake_case fields, TLS verification, UTF-8 JSON, bounded retries, and secret-free logs. Prefer clear names and explicit failures over hidden fallback behavior.
