---
paths:
  - "tests/**/*.php"
---

# Tests

Prevents: tests that pass without checking behaviour and tests that touch real storage.

- Pest style (`test`, `expect`, datasets with `->with([...])`). One behaviour per test, named as a sentence.
- Feature tests use `Storage::fake('local')`; never read or write real files or `.env`.
- Assert the outcome, not just that it ran: job status, `metadata.metrics`, `metadata.errors` and row counts.
- Every new rejection reason or job status gets a test for it.
- Test data is fake (`example.com` emails, made-up names).
