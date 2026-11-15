#!/usr/bin/env bash
# Runs on the GitHub runner: ships the built app to one copy on the cPanel server.
#   deploy/ship.sh <app_dir> <public_dir>
# Env: DB_NAME, DB_USER, APP_URL (optional). Secrets come in on stdin (KEY=value lines)
# and are passed straight to the server's stdin – never on a command line.
set -euo pipefail
APP_DIR="$1"; PUBLIC_DIR="$2"
SECRETS="$(cat || true)"

echo "▶ Shipping to $APP_DIR"
ssh server "rm -rf '$APP_DIR.new' && mkdir -p '$APP_DIR.new' && tar xzf - -C '$APP_DIR.new'" < /tmp/app.tgz

# Keep .env, storage (uploads, logs, sessions) and the public-path pointer from the live release.
ssh server "A='$APP_DIR' bash -s" <<'SWAP'
set -e
mkdir -p "$A/storage"
[ -f "$A/.env" ] && cp -p "$A/.env" "$A.new/.env"
[ -f "$A/bootstrap/public_path.php" ] && cp -p "$A/bootstrap/public_path.php" "$A.new/bootstrap/public_path.php"
rm -rf "$A.new/storage" && mv "$A/storage" "$A.new/storage"
rm -rf "$A.old" && mv "$A" "$A.old" && mv "$A.new" "$A" && rm -rf "$A.old"
echo "Release swapped into $A"
SWAP

ssh server "mkdir -p '$PUBLIC_DIR' && rm -rf '$PUBLIC_DIR/build' && tar xzf - -C '$PUBLIC_DIR'" < /tmp/public.tgz

printf '%s\n' "$SECRETS" | ssh server "APP_DIR='$APP_DIR' PUBLIC_DIR='$PUBLIC_DIR' DB_NAME='$DB_NAME' DB_USER='$DB_USER' APP_URL='${APP_URL:-}' bash '$APP_DIR/deploy/remote.sh'"
