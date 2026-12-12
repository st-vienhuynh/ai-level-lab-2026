---
paths:
  - "app/Services/**/*.php"
  - "app/Repositories/**/*.php"
---

# Services and repositories

Prevents: business logic leaking into the database layer, row-by-row queries, and silent data loss.

- Services decide; repositories only read and write. No validation or status rules in a repository.
- Never query or insert inside a per-row loop. Buffer rows and write through the repository in chunks of `config('lab_import.chunk_size')`.
- Read files as streams (`readStream` + `fgetcsv`), never load a whole file into memory.
- A rejected row is recorded in `metadata.errors` with its line number and a snake_case reason; never skip a row silently.
- Any exception marks the job `FAILED` with `metadata.error` and is rethrown; do not swallow it.
- Log with a `job` uuid in the context (`import.*` event names) so one run can be traced end to end.
