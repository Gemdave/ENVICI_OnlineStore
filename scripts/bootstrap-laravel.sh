#!/usr/bin/env bash
# Install the Laravel framework around this repository's files (macOS, Linux, CI).
# Files already in the repository always win; the framework only fills in what is missing.
set -euo pipefail
cd "$(dirname "$0")/.."

command -v composer >/dev/null || { echo "Composer is required: https://getcomposer.org"; exit 1; }

# Step 1: download the official Laravel skeleton and copy in only the files we do not already have.
if [ ! -f artisan ]; then
  TMP="$(mktemp -d)"
  composer create-project "laravel/laravel${LARAVEL_VERSION:+:$LARAVEL_VERSION}" "$TMP/app" --no-install --no-scripts --no-interaction
  cp -Rn "$TMP/app/." .
  rm -rf "$TMP"
fi

# Step 2: environment file, empty SQLite file (used unless .env points at MySQL), dependencies, app key.
[ -f .env ] || cp .env.example .env
mkdir -p database && [ -f database/database.sqlite ] || touch database/database.sqlite
composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --no-interaction

echo "Done. Next: php artisan migrate --seed && php artisan serve"
