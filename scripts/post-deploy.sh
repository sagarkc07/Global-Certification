#!/usr/bin/env bash
#
# Run on the server (cPanel Terminal or SSH) after extracting a new package:
#   cd ~/global-certification && bash scripts/post-deploy.sh

set -euo pipefail

cd "$(dirname "$0")/.."

PHP_BIN="${PHP_BIN:-php}"
REQUIRED_PHP="8.3"

step() { printf '\n==> %s\n' "$1"; }
fail() { printf '\nERROR: %s\n' "$1" >&2; exit 1; }

step "Checking server PHP version"
SERVER_PHP="$($PHP_BIN -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
[ "$SERVER_PHP" = "$REQUIRED_PHP" ] || fail "Server PHP CLI is $SERVER_PHP, expected $REQUIRED_PHP. Select PHP $REQUIRED_PHP in cPanel > Select PHP Version, or run with PHP_BIN=/path/to/php83."

[ -f .env ] || fail ".env is missing. Copy .env.production.example to .env and fill it in."
grep -q '^APP_KEY=base64:' .env || fail "APP_KEY is empty in .env. Generate one locally with: php artisan key:generate --show"
grep -q '^APP_ENV=production' .env || fail "APP_ENV must be production."
grep -q '^APP_DEBUG=false' .env || fail "APP_DEBUG must be false in production."

# Phone notifications are optional: warn, don't stop the deploy.
$PHP_BIN -r 'exit(extension_loaded("openssl") && extension_loaded("curl") ? 0 : 1);' \
    || printf 'WARNING: enable the openssl and curl PHP extensions (Select PHP Version > Extensions) for phone notifications.\n'
grep -q '^VAPID_PUBLIC_KEY=.\+' .env \
    || printf 'NOTE: phone notifications are off. Turn them on once with: php artisan push:keys --write\n'

step "Ensuring writable storage directories exist"
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

step "Entering maintenance mode"
$PHP_BIN artisan down --retry=30 || true

# If anything below fails the site deliberately stays in maintenance mode,
# because serving new code against a half-migrated database causes errors.
trap 'printf "\nDEPLOY FAILED. The site is still in maintenance mode.\nFix the error above, then re-run this script (or run: php artisan up).\n" >&2' ERR

step "Running database migrations"
$PHP_BIN artisan migrate --force

step "Linking public storage"
[ -L public/storage ] || $PHP_BIN artisan storage:link

step "Caching config, routes, views and components"
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan optimize

step "Leaving maintenance mode"
$PHP_BIN artisan up

printf '\nDeployment finished. Open https://your-domain.com/up and confirm it says "Application up".\n'
