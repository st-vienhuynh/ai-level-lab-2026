#!/usr/bin/env bash
# Create an isolated workspace for one task: its own worktree, branch, MySQL
# schema, port and Redis key prefix (queue and cache). Run inside the sandbox.
#   scripts/worktree-new.sh <task> [base-ref]     e.g. scripts/worktree-new.sh fix-invoice
set -euo pipefail

MAX_WORKTREES=3
PORTS=(8001 8002 8003)

usage() { echo "usage: $0 <task> [base-ref]   (task: lowercase letters, digits, dashes)" >&2; exit 2; }

task="${1:-}"
base="${2:-origin/main}"
[[ "$task" =~ ^[a-z0-9]+(-[a-z0-9]+)*$ ]] || usage
[ -f /.dockerenv ] || { echo "Run this inside the sandbox (Dev Container)." >&2; exit 2; }

# Repo root of the main checkout, even when called from inside a worktree.
root="$(dirname "$(git rev-parse --path-format=absolute --git-common-dir)")"
dir="$root/.claude/worktrees/$task"
schema="lab_${task//-/_}"

[ -e "$dir" ] && { echo "Worktree already exists: $dir" >&2; exit 2; }
count="$(git -C "$root" worktree list --porcelain | grep -c "^worktree $root/.claude/worktrees/" || true)"
if [ "$count" -ge "$MAX_WORKTREES" ]; then
  echo "Already $count task worktrees (max $MAX_WORKTREES). Remove one with scripts/worktree-remove.sh." >&2
  exit 2
fi

port=""
for p in "${PORTS[@]}"; do
  if ! grep -qs "^APP_URL=http://localhost:$p\$" "$root"/.claude/worktrees/*/.env; then port="$p"; break; fi
done
[ -n "$port" ] || { echo "No free port in ${PORTS[*]}." >&2; exit 2; }

start=$SECONDS
git -C "$root" worktree add --quiet --no-track -b "level/$task" "$dir" "$base"

set_env() { # set_env KEY VALUE: replace or append in the worktree .env
  if grep -q "^$1=" "$dir/.env"; then sed -i "s|^$1=.*|$1=$2|" "$dir/.env"; else echo "$1=$2" >> "$dir/.env"; fi
}
cp "$root/.env" "$dir/.env"
set_env DB_DATABASE "$schema"
set_env APP_URL "http://localhost:$port"
set_env REDIS_PREFIX "$task-"
set_env CACHE_PREFIX "$task-cache-"

php -r '$p = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
$p->exec("CREATE DATABASE IF NOT EXISTS `".$argv[1]."` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");' "$schema"

cd "$dir"
composer install --no-interaction --no-progress --quiet
php artisan migrate --force --no-interaction --quiet

echo "Ready in $((SECONDS - start)) s: $dir"
echo "  branch level/$task, schema $schema, port $port, redis prefix $task-"
echo "  next: cd $dir && claude    (serve: php artisan serve --host=0.0.0.0 --port=$port)"
