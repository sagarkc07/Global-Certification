#!/usr/bin/env bash
#
# Builds a production-ready zip for Babal.Host (cPanel shared hosting).
# Usage: composer deploy:package   (or: bash scripts/package-for-cpanel.sh)
#
# The zip contains vendor/ (no dev packages) and compiled assets in public/build,
# so the server never needs to run composer or npm.

set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

REQUIRED_PHP="8.3"
STAMP="$(date +%Y%m%d-%H%M%S)"
BUILD_DIR="$ROOT/build/package"
ZIP_PATH="$ROOT/build/global-certification-$STAMP.zip"

step() { printf '\n\033[1;34m==> %s\033[0m\n' "$1"; }
fail() { printf '\n\033[1;31mERROR: %s\033[0m\n' "$1" >&2; exit 1; }

step "Checking local PHP version matches production ($REQUIRED_PHP)"
LOCAL_PHP="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
[ "$LOCAL_PHP" = "$REQUIRED_PHP" ] || fail "Local PHP is $LOCAL_PHP but production is $REQUIRED_PHP."

if git rev-parse --is-inside-work-tree >/dev/null 2>&1 && [ -n "$(git status --porcelain)" ]; then
    fail "You have uncommitted changes. Commit them first so every deployment matches a git commit."
fi

step "Running all quality checks (lint, static analysis, tests on SQLite + MySQL, asset build)"
composer check || fail "Checks failed. Fix the problems above before deploying."

step "Copying application files"
rm -rf "$BUILD_DIR"
mkdir -p "$BUILD_DIR"
rsync -a \
    --exclude='/.git/' \
    --exclude='/.github/' \
    --exclude='/.cursor/' \
    --exclude='/build/' \
    --exclude='/node_modules/' \
    --exclude='/vendor/' \
    --exclude='/tests/' \
    --exclude='/Photos/' \
    --exclude='.DS_Store' \
    --exclude='.env' \
    --exclude='.env.backup' \
    --exclude='.phpunit.cache/' \
    --exclude='.phpunit.result.cache' \
    --exclude='public/hot' \
    --exclude='public/storage' \
    --exclude='database/*.sqlite' \
    --exclude='bootstrap/cache/*.php' \
    --exclude='storage/logs/*.log' \
    --exclude='storage/framework/cache/data/*' \
    --exclude='storage/framework/sessions/*' \
    --exclude='storage/framework/views/*.php' \
    --exclude='storage/framework/views/*/' \
    --exclude='storage/framework/testing/*/' \
    --include='storage/app/private/.gitignore' \
    --include='storage/app/public/.gitignore' \
    --exclude='storage/app/private/*' \
    --exclude='storage/app/public/*' \
    --exclude='storage/pail/' \
    ./ "$BUILD_DIR/"

step "Installing production PHP dependencies (no dev packages)"
(
    cd "$BUILD_DIR"
    # Scripts must run so bootstrap/cache/packages.php is regenerated without dev-only providers.
    composer install --no-dev --optimize-autoloader --no-interaction --no-progress
)

[ -f "$BUILD_DIR/public/build/manifest.json" ] || fail "public/build/manifest.json is missing; the asset build did not run."

step "Verifying the production build boots without dev packages"
(
    cd "$BUILD_DIR"
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64)" APP_ENV=production php artisan about --only=environment >/dev/null \
        || fail "The production build failed to boot. A dev-only package is probably used in app code."
)

step "Removing files the server does not need"
rm -rf "$BUILD_DIR/node_modules" "$BUILD_DIR/package-lock.json" "$BUILD_DIR/vite.config.js" \
       "$BUILD_DIR/phpunit.xml" "$BUILD_DIR/phpstan.neon" "$BUILD_DIR/pint.json" \
       "$BUILD_DIR/.editorconfig" "$BUILD_DIR/.npmrc"

if LC_ALL=C find "$BUILD_DIR" -name '*[! -~]*' | grep -q .; then
    LC_ALL=C find "$BUILD_DIR" -name '*[! -~]*' >&2
    fail "Found file names with non-ASCII characters (listed above). They can break FTP/zip uploads; rename them."
fi

step "Creating zip"
(cd "$BUILD_DIR" && zip -qr -X "$ZIP_PATH" .)
rm -rf "$BUILD_DIR"

printf '\n\033[1;32mPackage ready:\033[0m %s\n' "$ZIP_PATH"
printf 'Size: %s\n' "$(du -h "$ZIP_PATH" | cut -f1)"
printf 'Next: follow DEPLOYMENT.md (upload, extract, then run scripts/post-deploy.sh on the server).\n'
