#!/usr/bin/env bash
# Remove a task workspace made by worktree-new.sh: worktree, schema, merged
# branch, then prune. Refuses a worktree with uncommitted changes.
#   scripts/worktree-remove.sh <task>
set -euo pipefail

task="${1:-}"
[[ "$task" =~ ^[a-z0-9]+(-[a-z0-9]+)*$ ]] || { echo "usage: $0 <task>" >&2; exit 2; }
[ -f /.dockerenv ] || { echo "Run this inside the sandbox (Dev Container)." >&2; exit 2; }

root="$(dirname "$(git rev-parse --path-format=absolute --git-common-dir)")"
dir="$root/.claude/worktrees/$task"
schema="lab_${task//-/_}"

[ -d "$dir" ] || { echo "No worktree: $dir" >&2; exit 2; }

# Worktree first: if it has uncommitted work this fails and nothing else is touched.
git -C "$root" worktree remove "$dir"

php -r '$p = new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"), getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
$p->exec("DROP DATABASE IF EXISTS `".$argv[1]."`");' "$schema"

if git -C "$root" branch -d "level/$task" >/dev/null 2>&1; then
  echo "Deleted merged branch level/$task"
else
  echo "Kept branch level/$task (not merged yet)"
fi
git -C "$root" worktree prune
echo "Removed $task (schema $schema dropped)"
