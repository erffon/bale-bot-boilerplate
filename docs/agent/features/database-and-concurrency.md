# Database and Concurrency

The schema uses InnoDB and `utf8mb4`; all application SQL goes through PDO prepared statements. `updates.update_id` is the idempotency key. Insert with `INSERT IGNORE`, then claim pending or expired work with one conditional update and a short lease. State read-modify-write uses a transaction and `SELECT ... FOR UPDATE` for only the affected scope.

Keep transactions short and never make Bale HTTP requests while holding a row lock. Use indexes that match lookup and work-claim predicates. Do not keep PDO connections persistent across PHP requests. For additional workers, retain atomic claims and add bounded queue batches. Side effects and DB completion cannot be made one atomic transaction across Bale and MySQL: handlers should be safe to retry and use application-level deduplication for consequential actions.

Keep PII to a minimum, define retention for raw update payloads, and avoid storing full messages unless product behavior requires it.

## Change Rules

Use repositories for persistence, prepared statements for every value, and explicit transaction boundaries (single responsibility). Never call Bale while holding a DB lock. Keep schema and code changes aligned, preserve unique update IDs and lease claims, and use indexes for each queue lookup. Avoid global locks and unbounded queries.
