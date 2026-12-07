#!/usr/bin/env bash
# Bootstrap Laravel 13 in the existing Galeri-Sekolah Git working tree.
# Run as root only after the repository has been moved to /var/www/galeri-sekolah.
set -Eeuo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "ERROR: run this script as root." >&2
    exit 1
fi

APP_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd -P)"
EXPECTED_DIR="/var/www/galeri-sekolah"
SECRET_FILE="/root/galeri-sekolah-db.env"

if [[ "$APP_DIR" != "$EXPECTED_DIR" ]]; then
    echo "ERROR: repository must be located at $EXPECTED_DIR." >&2
    echo "Current path: $APP_DIR" >&2
    exit 1
fi

if [[ ! -d "$APP_DIR/.git" ]]; then
    echo "ERROR: expected Git working tree at $APP_DIR." >&2
    exit 1
fi

BRANCH="$(git -C "$APP_DIR" branch --show-current)"
if [[ "$BRANCH" != "feature/phase-1-foundation" ]]; then
    echo "ERROR: expected branch feature/phase-1-foundation; found $BRANCH." >&2
    exit 1
fi

if [[ -n "$(git -C "$APP_DIR" status --porcelain)" ]]; then
    echo "ERROR: Git worktree is not clean. Inspect git status before proceeding." >&2
    git -C "$APP_DIR" status --short
    exit 1
fi

if [[ -e "$APP_DIR/artisan" || -e "$APP_DIR/composer.json" ]]; then
    echo "ERROR: Laravel application files already exist. Refusing to overwrite." >&2
    exit 1
fi

for path in "$APP_DIR/docs" "$APP_DIR/scripts" "$APP_DIR/README.md" "$APP_DIR/.gitignore"; do
    [[ -e "$path" ]] || {
        echo "ERROR: expected project foundation missing: $path" >&2
        exit 1
    }
done

# This is an explicitly root-managed server bootstrap. Composer plugins remain
# subject to Composer's normal allow-list and project lockfile.
export COMPOSER_ALLOW_SUPERUSER=1

for command_name in php composer node npm python3 tar; do
    command -v "$command_name" >/dev/null 2>&1 || {
        echo "ERROR: required command not found: $command_name" >&2
        exit 1
    }
done

php -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || {
    echo "ERROR: Laravel 13 requires PHP 8.3 or newer." >&2
    exit 1
}

php -m | grep -qi '^pdo_pgsql$' || {
    echo "ERROR: PHP extension pdo_pgsql is missing." >&2
    exit 1
}

if [[ ! -f "$SECRET_FILE" ]]; then
    echo "ERROR: database credential file not found: $SECRET_FILE" >&2
    exit 1
fi

if [[ "$(stat -c '%u:%a' "$SECRET_FILE")" != "0:600" ]]; then
    echo "ERROR: database credential file must be root-owned with mode 600." >&2
    exit 1
fi

if ! systemctl is-active --quiet postgresql ||
   ! systemctl is-active --quiet php8.4-fpm ||
   ! systemctl is-active --quiet nginx; then
    echo "ERROR: PostgreSQL, PHP-FPM, and Nginx must be active." >&2
    exit 1
fi

if ! ss -lnt | grep -q '127\.0\.0\.1:8080'; then
    echo "ERROR: Nginx loopback listener 127.0.0.1:8080 was not found." >&2
    exit 1
fi

echo "===== RUNTIME VERSIONS ====="
php -v | head -n 1
composer --version
node --version
npm --version

STAGE="$(mktemp -d /tmp/galeri-laravel-bootstrap.XXXXXX)"
cleanup() {
    rm -rf "$STAGE"
}
trap cleanup EXIT

cp -a "$APP_DIR/README.md" "$STAGE/PROJECT-README.md"
cp -a "$APP_DIR/.gitignore" "$STAGE/PROJECT-GITIGNORE"

echo
echo "===== CREATE LARAVEL 13 SCAFFOLD IN TEMPORARY DIRECTORY ====="
composer create-project laravel/laravel:^13.0 "$STAGE/app" \
    --no-interaction --prefer-dist

[[ -f "$STAGE/app/artisan" && -f "$STAGE/app/.env.example" ]] || {
    echo "ERROR: Laravel scaffold did not produce the expected files." >&2
    exit 1
}

echo
echo "===== COPY FRAMEWORK SCAFFOLD INTO PROJECT WORKTREE ====="
# The existing .git, docs, scripts, project README, and project .gitignore are preserved.
tar -C "$STAGE/app" \
    --exclude='./.git' \
    --exclude='./.env' \
    --exclude='./vendor' \
    --exclude='./node_modules' \
    -cf - . | tar -C "$APP_DIR" -xf -

cp -a "$STAGE/PROJECT-README.md" "$APP_DIR/README.md"
cp -a "$STAGE/PROJECT-GITIGNORE" "$APP_DIR/.gitignore"

# This project uses PostgreSQL, not Laravel's local SQLite placeholder.
rm -f "$APP_DIR/database/database.sqlite"

if [[ ! -f "$APP_DIR/.env.example" ]]; then
    echo "ERROR: Laravel .env.example missing after scaffold copy." >&2
    exit 1
fi

if [[ -e "$APP_DIR/.env" ]]; then
    echo "ERROR: .env unexpectedly exists; refusing to overwrite it." >&2
    exit 1
fi

cp "$APP_DIR/.env.example" "$APP_DIR/.env"
chmod 640 "$APP_DIR/.env"

echo
echo "===== APPLY DATABASE CONFIGURATION WITHOUT PRINTING PASSWORD ====="
set +x
# shellcheck disable=SC1090
source "$SECRET_FILE"

if [[ "${DB_HOST:-}" != "127.0.0.1" ||
      "${DB_PORT:-}" != "5432" ||
      "${DB_DATABASE:-}" != "galeri_sekolah" ||
      "${DB_USERNAME:-}" != "galeri_app" ||
      -z "${DB_PASSWORD:-}" ]]; then
    echo "ERROR: database credential file contains unexpected connection settings." >&2
    exit 1
fi

export APP_ENV_VALUE="production"
export APP_DEBUG_VALUE="false"
export APP_NAME_VALUE="Galeri Sekolah"
export APP_URL_VALUE="http://localhost"
export DB_CONNECTION_VALUE="pgsql"
export DB_HOST_VALUE="$DB_HOST"
export DB_PORT_VALUE="$DB_PORT"
export DB_DATABASE_VALUE="$DB_DATABASE"
export DB_USERNAME_VALUE="$DB_USERNAME"
export DB_PASSWORD_VALUE="$DB_PASSWORD"
export CACHE_STORE_VALUE="file"
export SESSION_DRIVER_VALUE="file"
export QUEUE_CONNECTION_VALUE="database"
export LOG_LEVEL_VALUE="warning"

python3 - "$APP_DIR/.env" <<'PY'
from pathlib import Path
import os
import sys

path = Path(sys.argv[1])
values = {
    "APP_NAME": os.environ["APP_NAME_VALUE"],
    "APP_ENV": os.environ["APP_ENV_VALUE"],
    "APP_DEBUG": os.environ["APP_DEBUG_VALUE"],
    "APP_URL": os.environ["APP_URL_VALUE"],
    "DB_CONNECTION": os.environ["DB_CONNECTION_VALUE"],
    "DB_HOST": os.environ["DB_HOST_VALUE"],
    "DB_PORT": os.environ["DB_PORT_VALUE"],
    "DB_DATABASE": os.environ["DB_DATABASE_VALUE"],
    "DB_USERNAME": os.environ["DB_USERNAME_VALUE"],
    "DB_PASSWORD": os.environ["DB_PASSWORD_VALUE"],
    "CACHE_STORE": os.environ["CACHE_STORE_VALUE"],
    "SESSION_DRIVER": os.environ["SESSION_DRIVER_VALUE"],
    "QUEUE_CONNECTION": os.environ["QUEUE_CONNECTION_VALUE"],
    "LOG_LEVEL": os.environ["LOG_LEVEL_VALUE"],
}

lines = path.read_text().splitlines()
seen = set()
for index, line in enumerate(lines):
    if not line or line.lstrip().startswith("#") or "=" not in line:
        continue
    key = line.split("=", 1)[0]
    if key in values:
        value = values[key]
        if key in {"APP_NAME", "DB_PASSWORD"}:
            value = '"' + value.replace("\\", "\\\\").replace('"', '\\"') + '"'
        lines[index] = f"{key}={value}"
        seen.add(key)

for key, value in values.items():
    if key not in seen:
        if key in {"APP_NAME", "DB_PASSWORD"}:
            value = '"' + value.replace("\\", "\\\\").replace('"', '\\"') + '"'
        lines.append(f"{key}={value}")

path.write_text("\n".join(lines) + "\n")
PY

unset DB_PASSWORD DB_PASSWORD_VALUE

echo
echo "===== INSTALL PHP DEPENDENCIES ====="
cd "$APP_DIR"
composer install --no-interaction --prefer-dist --optimize-autoloader
composer validate --no-check-publish

echo
echo "===== GENERATE LARAVEL APPLICATION KEY ====="
php artisan key:generate --force

echo
echo "===== INSTALL FRONTEND DEPENDENCIES AND BUILD ====="
if [[ -f package-lock.json ]]; then
    npm ci --no-audit --no-fund
else
    npm install --no-audit --no-fund
fi
npm run build

echo
echo "===== RUN INITIAL DATABASE MIGRATIONS ====="
php artisan migrate --force

echo
echo "===== SET FILE OWNERSHIP AND RUNTIME PERMISSIONS ====="
chown -R root:www-data "$APP_DIR"
chmod 640 "$APP_DIR/.env"
chmod -R g+rX "$APP_DIR"
for writable in "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"; do
    if [[ -d "$writable" ]]; then
        chown -R root:www-data "$writable"
        find "$writable" -type d -exec chmod 2770 {} +
        find "$writable" -type f -exec chmod 660 {} +
    fi
done

echo
echo "===== CLEAR CACHED CONFIGURATION ====="
php artisan optimize:clear

echo
echo "===== RELOAD NGINX ====="
nginx -t
systemctl reload nginx

echo
echo "===== LOCAL HTTP SMOKE TEST ====="
HTTP_CODE="$(curl -sS -o "$STAGE/http-response.txt" -w '%{http_code}' http://127.0.0.1:8080/)"
echo "HTTP status: $HTTP_CODE"
if [[ "$HTTP_CODE" != "200" ]]; then
    echo "ERROR: expected HTTP 200 after Laravel scaffold." >&2
    echo "Recent Nginx error log:" >&2
    tail -n 30 /var/log/nginx/galeri-error.log 2>/dev/null || true
    echo "Recent Laravel log:" >&2
    tail -n 30 "$APP_DIR/storage/logs/laravel.log" 2>/dev/null || true
    exit 1
fi

echo
echo "===== GIT STATUS ====="
git -C "$APP_DIR" status --short
git -C "$APP_DIR" check-ignore .env

echo
echo "LARAVEL 13 BOOTSTRAP COMPLETED."
echo "Application path: $APP_DIR"
echo "Local origin: http://127.0.0.1:8080"
echo "The APP_URL is temporarily http://localhost and must be updated after the school hostname is decided."
echo "The .env file and DB password were not printed."
