# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

Public personal lab for AI-driven development levels (`LEVELS.md`). Fake data only; nothing from real company projects.

## Commands
Setup and full checks are in `README.md`. Also useful:
```bash
./vendor/bin/pest --filter="<test name>"                    # one test
QUEUE_CONNECTION=sync php artisan lab:import-csv demo.csv   # run an import without a worker
```
Locally `QUEUE_CONNECTION=database`, so a plain `lab:import-csv` only queues the job; tests force `sync`.

## Code layout
`Console/Commands` → `Jobs` → `Services` → `Repositories` → `Models`. Commands never touch models directly.
Environment-dependent values go in `config/lab_import.php`; fixed CSV layout values go in `App\Support\ContactCsvSchema`. No literals in services.

## Rules
- Never read, print or edit `.env*` (only `.env.example`, placeholders). Never push; the user pushes.
- Work on a `level/...` branch and open a PR with the template (Level, Plan, Evidence). CI (gitleaks, pint, phpstan, pest) must be green.
- `CLAUDE.md`, `.claude/rules/` and `.claude/skills/` change only through a reviewed PR. Owner: st-vienhuynh. Approved agent: Claude Code.
