#!/usr/bin/env bash
# Run Laravel migrations as galeri_owner through galeri_migrator.
set -Eeuo pipefail
set +x
umask 077

MODE="${1:---check}"

if [[ "$MODE" != "--check" && "$MODE" != "--apply" ]]; then
    echo "Usage: $0 [--check|--apply]" >&2
    exit 2
fi

if [[ "$EUID" -ne 0 ]]; then
    echo "ERROR: run as root." >&2
    exit 1
fi

APP_DIR="/var/www/galeri-sekolah"
SECRET_FILE="/root/galeri-sekolah-migrator.env"

cd "$APP_DIR"

[[ -f artisan && -f config/database.php ]] || {
    echo "ERROR: Laravel application not found." >&2
    exit 1
}

[[ -f "$SECRET_FILE" && ! -L "$SECRET_FILE" ]] || {
    echo "ERROR: migrator credentials missing or unsafe." >&2
    exit 1
}

[[ "$(stat -c '%u:%a' "$SECRET_FILE")" == "0:600" ]] || {
    echo "ERROR: migrator credential file must be root-owned mode 600." >&2
    exit 1
}

systemctl is-active --quiet postgresql || {
    echo "ERROR: PostgreSQL is not active." >&2
    exit 1
}

source "$SECRET_FILE"

: "${DB_HOST:?}"
: "${DB_PORT:?}"
: "${DB_DATABASE:?}"
: "${DB_MIGRATOR_USERNAME:?}"
: "${DB_MIGRATOR_PASSWORD:?}"
: "${DB_OWNER_ROLE:?}"

if [[ "$DB_HOST" != "127.0.0.1" ||
      "$DB_PORT" != "5432" ||
      "$DB_DATABASE" != "galeri_sekolah" ||
      "$DB_MIGRATOR_USERNAME" != "galeri_migrator" ||
      "$DB_OWNER_ROLE" != "galeri_owner" ]]; then
    echo "ERROR: unexpected migrator settings." >&2
    exit 1
fi

export DB_HOST DB_PORT DB_DATABASE
export PGOPTIONS="-c role=${DB_OWNER_ROLE}"
export DB_MIGRATOR_USERNAME DB_MIGRATOR_PASSWORD

IDENTITY="$(
    PGPASSWORD="$DB_MIGRATOR_PASSWORD" \
    psql -h "$DB_HOST" -p "$DB_PORT" \
        -U "$DB_MIGRATOR_USERNAME" -d "$DB_DATABASE" \
        -X -At -F '|' -v ON_ERROR_STOP=1 \
        -c "SELECT session_user, current_user"
)"

if [[ "$IDENTITY" != "$DB_MIGRATOR_USERNAME|$DB_OWNER_ROLE" ]]; then
    echo "ERROR: expected migrator login with owner execution role." >&2
    exit 1
fi

DATABASE_OWNER="$(
    PGPASSWORD="$DB_MIGRATOR_PASSWORD"     psql -h "$DB_HOST" -p "$DB_PORT"         -U "$DB_MIGRATOR_USERNAME" -d "$DB_DATABASE"         -X -At -v ON_ERROR_STOP=1         -c "SELECT pg_get_userbyid(datdba)
            FROM pg_database
            WHERE datname = current_database()"
)"

if [[ "$DATABASE_OWNER" != "$DB_OWNER_ROLE" ]]; then
    echo "ERROR: production database is not owned by $DB_OWNER_ROLE." >&2
    echo "Observed owner: $DATABASE_OWNER" >&2
    exit 1
fi

TEMP_DIR="$(mktemp -d /tmp/galeri-migrator.XXXXXX)"
chmod 700 "$TEMP_DIR"

cleanup() {
    local rc=$?
    set +e
    unset PGOPTIONS PGPASSWORD DB_MIGRATOR_PASSWORD
    rm -rf "$TEMP_DIR"
}
trap cleanup EXIT

export APP_CONFIG_CACHE="$TEMP_DIR/config.php"

echo "===== BUILD PRIVATE MIGRATION CONFIG ====="
php artisan config:cache
chmod 600 "$APP_CONFIG_CACHE"

[[ "$(stat -c '%u:%a' "$APP_CONFIG_CACHE")" == "0:600" ]] || {
    echo "ERROR: unsafe temporary configuration cache." >&2
    exit 1
}

echo
echo "===== VERIFY MIGRATION STATUS ====="
php artisan migrate:status --database=pgsql_migrator --no-ansi

if [[ "$MODE" == "--check" ]]; then
    echo
    echo "CHECK ONLY: no migrations were executed."
    exit 0
fi

echo
echo "===== APPLY MIGRATIONS AS galeri_owner ====="
php artisan migrate \
    --database=pgsql_migrator \
    --force \
    --no-interaction

echo
echo "MIGRATIONS COMPLETED."
