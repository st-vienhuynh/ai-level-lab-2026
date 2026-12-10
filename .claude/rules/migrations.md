---
paths:
  - "database/migrations/**/*.php"
---

# Migrations

Prevents: editing history that already ran and schemas that break the status logic.

- Never edit a migration that is already on `main`; add a new migration instead.
- Every migration has a working `down()`.
- Status columns are `unsignedTinyInteger` backed by an int enum in `app/Enums`; add the enum case in the same PR.
- Columns filtered or joined on (uuid, status, foreign keys, email) get an index.
- Migrations must run on sqlite (tests) and MySQL; avoid driver-specific SQL.
