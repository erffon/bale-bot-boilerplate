# Routing and State

`Update::fromArray()` validates only the required integer `update_id`, exposes the first update type, and preserves the complete payload for forward compatibility. `UpdateHandler` is a replaceable example dispatcher. Route new update types through focused handlers, keep each handler narrow, and make missing optional fields a normal case.

`StateRepository` stores JSON keyed by an application-defined `scope_key`. Use stable names such as `user:<id>` or `chat:<id>`, never concatenate untrusted input into SQL. Use `updateAtomically()` when a state change depends on the previous value. Keep network calls outside its transaction. Do not put large histories or secrets in state.

## Change Rules

Keep dispatch separate from business actions and state persistence (single responsibility). Add new update support through focused handlers without rejecting unknown fields. Keep state transitions explicit, atomic, and scoped; avoid duplicate routing logic and hidden global state.
