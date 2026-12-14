# Routing and State

`Update::fromArray()` validates the required integer `update_id`, exposes the first update type, and preserves the complete payload for forward compatibility. `UpdateContext::fromUpdate()` extracts common IDs, sender fields, text, command, thread, and callback data once per update while retaining the typed data and raw payload. `src/core.php` loads feature `main.php` callables during bootstrap; `Core` dispatches each context to them in sorted folder order until one returns `true`. Keep missing optional fields normal and return `false` when a feature does not match.

`UpdateHandler` remains responsible for update lifecycle work: logging, profile persistence, callback acknowledgement, feature dispatch, and state bookkeeping. Do not put command-specific behavior there. Feature handlers can use the shared `BotRuntime` services, and state changes should remain atomic; do not hold a state transaction open while making an outbound Bale API call.

`StateRepository` stores JSON keyed by an application-defined `scope_key`. Use stable names such as `user:<id>` or `chat:<id>`, never concatenate untrusted input into SQL. Use `updateAtomically()` when a state change depends on the previous value. Keep network calls outside its transaction. Do not put large histories or secrets in state.

## Change Rules

Keep dispatch separate from business actions and state persistence (single responsibility). Add new update support through focused handlers without rejecting unknown fields. Keep state transitions explicit, atomic, and scoped; avoid duplicate routing logic and hidden global state.
