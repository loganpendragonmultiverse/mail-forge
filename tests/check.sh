#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
find public src tests ops -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
for script in public/assets/*.js; do node --check "$script"; done
MAILFORGE_ENV_FILE=/dev/null php tests/check.php
