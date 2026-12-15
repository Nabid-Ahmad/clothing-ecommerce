#!/usr/bin/env bash
# Builds a ready-to-upload release package (release.zip).
# The server then needs only PHP + MySQL: no npm, no Node, no Composer.
# Run this on YOUR computer:  bash build-release.sh
set -euo pipefail

cd "$(dirname "$0")"
STAGE="$(mktemp -d)"
trap 'rm -rf "$STAGE"' EXIT

echo "==> 1/4 Building CSS/JS (Vite)"
npm ci --silent
npm run build --silent

echo "==> 2/4 Copying project files"
rsync -a \
  --exclude='.env' --exclude='.env.*' --exclude='.git' --exclude='node_modules' \
  --exclude='vendor' --exclude='tests' --exclude='docs' --exclude='e-commerce' \
  --exclude='storage/logs/*' --exclude='storage/framework/cache/data/*' \
  --exclude='storage/framework/sessions/*' --exclude='storage/framework/views/*' \
  --exclude='storage/app/public/*' --exclude='public/storage' --exclude='public/hot' \
  --exclude='bootstrap/cache/*.php' --exclude='release.zip' --exclude='*.sqlite' \
  ./ "$STAGE/"
cp .env.production.example "$STAGE/.env.production.example"

echo "==> 3/4 Installing production PHP packages (no dev tools)"
(cd "$STAGE" && composer install --no-dev --optimize-autoloader --no-interaction --quiet)
mkdir -p "$STAGE/storage/logs" "$STAGE/storage/app/public" \
  "$STAGE/storage/framework/cache/data" "$STAGE/storage/framework/sessions" "$STAGE/storage/framework/views"

echo "==> 4/4 Zipping"
rm -f release.zip
(cd "$STAGE" && zip -rq "$OLDPWD/release.zip" .)

echo
echo "Done: release.zip ($(du -h release.zip | cut -f1))"
echo "Upload it to the server and unzip. Then follow DEPLOYMENT.md from step 3 (.env)."
