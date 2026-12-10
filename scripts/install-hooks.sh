#!/usr/bin/env bash
# Point git at the versioned hooks in .githooks/.
set -euo pipefail
git config core.hooksPath .githooks
echo "Git hooks installed from .githooks/"
