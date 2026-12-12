#!/usr/bin/env bash
# First-time setup inside the sandbox. Safe to run again.
set -euo pipefail

git config --global --add safe.directory /workspace

composer install --no-interaction --no-progress

if [ ! -f .env ]; then
  cp .env.example .env
fi
if grep -q '^APP_KEY=$' .env; then
  php artisan key:generate --no-interaction
fi

php artisan migrate --force --no-interaction
./scripts/install-hooks.sh

echo "Sandbox ready."
