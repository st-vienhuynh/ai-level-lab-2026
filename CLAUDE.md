# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this repo is

A personal learning lab for AI-driven development levels (see `LEVELS.md`). It is public: use only fake data, never add anything from real company projects, and never commit secrets.

## Commands

```bash
composer install
cp .env.example .env && php artisan key:generate && php artisan migrate
./scripts/install-hooks.sh                 # enable the gitleaks pre-commit hook (once per clone)

./vendor/bin/pint --test                   # style check (pint without --test fixes)
./vendor/bin/phpstan analyse --memory-limit=1G
./vendor/bin/pest                          # all tests
./vendor/bin/pest tests/Unit/ContactRowValidatorTest.php   # one file
./vendor/bin/pest --filter="reports rejected lines"        # one test by name
gitleaks git --redact                      # secret scan of history

QUEUE_CONNECTION=sync php artisan lab:import-csv demo.csv  # run an import inline
```

CI (`.github/workflows/ci.yml`) runs gitleaks, pint `--test`, phpstan and pest on every PR; all must be green.

## Architecture

Layers: `Console/Commands` → `Jobs` → `Services` → `Repositories` → Eloquent `Models`.

- `lab:import-csv {file}` (`ImportCsvCommand`) validates the file name with `ContactCsvSchema::isValidFileName`, creates an `import_jobs` row (PENDING) and dispatches `ProcessCsvImport`.
- `ProcessCsvImport` loads the job by uuid and only runs it while it is PENDING (`ImportJobStatus::isProcessable`).
- `CsvImportService` streams the file from `config('lab_import.disk')` / `lab_import.directory`, checks the header against `ContactCsvSchema::HEADER`, validates each row with `ContactRowValidator`, and inserts valid rows in chunks of `lab_import.chunk_size` via `ContactRepository`.
- Job status and metadata:
  - `PROCESSING` when started; `FAILED` with `metadata.error` on any exception (missing file, wrong header, DB error), then the exception is rethrown.
  - Otherwise `metadata = {metrics: {total_rows, processed_rows, failed_rows}, errors: [{line, reason}]}` and the final status is `FAILED` (rows but none valid), `COMPLETED_WITH_ERRORS` (some rejected) or `COMPLETED`.
- Environment-dependent values live in `config/lab_import.php`; fixed CSV layout values live in `App\Support\ContactCsvSchema`.

## Tests

Pest. `tests/Pest.php` applies `RefreshDatabase` to `tests/Feature`. `phpunit.xml` uses in-memory sqlite and `QUEUE_CONNECTION=sync`, so dispatching the job runs it inline. Feature tests use `Storage::fake('local')` and write CSVs under `imports/`.

## Rules

- Never read, print or edit `.env*` files except `.env.example` (placeholders only). The agent is also denied `git push` and `gh repo/secret/api` in `.claude/settings.json`; the user pushes.
- Every change goes through a PR on a `level/...` branch, using `.github/PULL_REQUEST_TEMPLATE.md` (Level, Plan, Evidence).
- Changes to `CLAUDE.md`, `.claude/rules/` and `.claude/skills/` are reviewed like code.
