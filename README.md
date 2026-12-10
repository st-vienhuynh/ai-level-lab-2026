# ai-level-lab-2026

Personal learning lab for AI-driven development practices. Not a production project; all data is fake.

## Stack
Laravel 12, PHP 8.4, Pest, Pint, Larastan.

## Setup
```bash
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate
./scripts/install-hooks.sh   # gitleaks pre-commit hook
```

## Sample feature
`php artisan lab:import-csv <file>.csv` queues the import of `storage/app/private/imports/<file>.csv`
(header `name,email`) into `contacts`, tracking status and metrics in `import_jobs`.

## Checks
```bash
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=1G
./vendor/bin/pest
gitleaks git --redact
```

## Security rules
- Never commit `.env` or any secret; only `.env.example` with placeholder values.
- The gitleaks pre-commit hook and CI job block commits that contain secrets.
- The agent is denied reading `.env` files and pushing (`.claude/settings.json`).

See [LEVELS.md](LEVELS.md) for progress.
