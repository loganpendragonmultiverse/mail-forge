#!/usr/bin/env bash
# Run as a non-root user with MariaDB server and client tools installed.
set -eu
export PATH="$PATH:/usr/sbin"
cd "$(dirname "$0")/.."
test "$(id -u)" != 0
tmp=$(mktemp -d)
unset MILLIONVERIFIER_API_KEY STRIPE_SECRET_KEY STRIPE_WEBHOOK_SECRET
mariadb-install-db --no-defaults --datadir="$tmp/db" --auth-root-authentication-method=normal >"$tmp/install.log"
mariadbd --no-defaults --datadir="$tmp/db" --socket="$tmp/test.sock" --skip-networking --pid-file="$tmp/pid" --log-error="$tmp/log" &
pid=$!
trap 'kill "$pid" 2>/dev/null || true; wait "$pid" || true; rm -rf -- "$tmp"' EXIT
db(){ mariadb --no-defaults --socket="$tmp/test.sock" -uroot "$@"; }
for i in $(seq 1 60); do if db -e 'SELECT 1' >/dev/null 2>&1; then break; fi; sleep .25; done
db -e 'CREATE DATABASE mailforge_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
for f in migrations/*.sql; do db mailforge_test < "$f"; done
export DB_DSN="mysql:unix_socket=$tmp/test.sock;dbname=mailforge_test;charset=utf8mb4" DB_USER=root DB_PASSWORD=''
python3 -B tests/web_flow.py
