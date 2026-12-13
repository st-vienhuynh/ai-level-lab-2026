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

## Sandbox (Dev Container)
The agent, PHP, MySQL and Redis run in `.devcontainer/` (same image as CI). Open the repo with
"Reopen in Container" (VS Code Dev Containers) or run:
```bash
docker compose -f .devcontainer/docker-compose.yml up -d --build
docker compose -f .devcontainer/docker-compose.yml exec app bash .devcontainer/post-create.sh
docker compose -f .devcontainer/docker-compose.yml exec app bash   # shell inside the sandbox
```
Nothing from the host is mounted except the repo: no SSH keys, cloud credentials or other projects.

### Run the agent inside the sandbox
Claude Code (pinned, auto-update off) is installed in the image. Start it from a shell in the container:
```bash
docker compose -f .devcontainer/docker-compose.yml exec app claude
```
Log in inside the container on first use. The login is stored in the `claude-config` volume, not on the host.
Check the isolation by asking the agent to list `/Users` or `~/.ssh`: both must not exist.
Pushing stays on the host; the agent inside has no SSH key.
The DB passwords in `docker-compose.yml` are throwaway values for the container network only.
Tests always use in-memory sqlite (`phpunit.xml` forces it), so they never touch the sandbox database.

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
