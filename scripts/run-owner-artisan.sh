#!/usr/bin/env bash
set -Eeuo pipefail
set +x
umask 077

ACTION="${1:-}"

if [[ "$#" -ne 1 ]] ||
   [[ "$ACTION" != "seed-roles" && "$ACTION" != "bootstrap-super-admin" ]]; then
    echo "Usage: $0 seed-roles|bootstrap-super-admin" >&2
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
    echo "ERROR: migrator credentials must be root-owned mode 600." >&2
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
export DB_MIGRATOR_USERNAME DB_MIGRATOR_PASSWORD
export DB_CONNECTION=pgsql_migrator
export PGOPTIONS="-c role=${DB_OWNER_ROLE}"

IDENTITY="$(
    PGPASSWORD="$DB_MIGRATOR_PASSWORD" \
    psql -h "$DB_HOST" -p "$DB_PORT" \
        -U "$DB_MIGRATOR_USERNAME" -d "$DB_DATABASE" \
        -X -At -F '|' -v ON_ERROR_STOP=1 \
        -c "SELECT session_user, current_user"
)"

if [[ "$IDENTITY" != "galeri_migrator|galeri_owner" ]]; then
    echo "ERROR: database execution identity mismatch." >&2
    exit 1
fi

DATABASE_OWNER="$(
    PGPASSWORD="$DB_MIGRATOR_PASSWORD" \
    psql -h "$DB_HOST" -p "$DB_PORT" \
        -U "$DB_MIGRATOR_USERNAME" -d "$DB_DATABASE" \
        -X -At -v ON_ERROR_STOP=1 \
        -c "SELECT pg_get_userbyid(datdba)
            FROM pg_database
            WHERE datname = current_database()"
)"

if [[ "$DATABASE_OWNER" != "galeri_owner" ]]; then
    echo "ERROR: production database owner mismatch." >&2
    exit 1
fi

TEMP_DIR="$(mktemp -d /tmp/galeri-owner-artisan.XXXXXX)"
chmod 700 "$TEMP_DIR"

cleanup() {
    local rc=$?
    set +e
    unset PGOPTIONS PGPASSWORD DB_MIGRATOR_PASSWORD
    rm -rf "$TEMP_DIR"
    exit "$rc"
}
trap cleanup EXIT

export APP_CONFIG_CACHE="$TEMP_DIR/config.php"

echo "===== BUILD PRIVATE DATABASE CONFIG ====="
php artisan config:cache
chmod 600 "$APP_CONFIG_CACHE"

[[ "$(stat -c '%u:%a' "$APP_CONFIG_CACHE")" == "0:600" ]] || {
    echo "ERROR: unsafe temporary configuration cache." >&2
    exit 1
}

echo
echo "===== VERIFY MIGRATION STATUS ====="

MIGRATION_STATUS="$(
    php artisan migrate:status \
        --database=pgsql_migrator \
        --no-ansi
)"

printf '%s\n' "$MIGRATION_STATUS"

PENDING_COUNT="$(
    printf '%s\n' "$MIGRATION_STATUS" |
    awk '$NF == "Pending" { count++ } END { print count + 0 }'
)"

if [[ "$PENDING_COUNT" -ne 0 ]]; then
    echo "ERROR: masih ada $PENDING_COUNT migrasi Pending."
    echo "Jalankan pemeriksaan/migrasi terlebih dahulu."
    exit 1
fi

case "$ACTION" in
    seed-roles)
        echo
        echo "===== SEED ROLE AND PERMISSIONS ====="

        php artisan db:seed \
            --class='Database\Seeders\RolePermissionSeeder' \
            --database=pgsql_migrator \
            --force \
            --no-interaction
        ;;

    bootstrap-super-admin)
        echo
        echo "===== BOOTSTRAP SUPER ADMIN ====="

        php artisan account:bootstrap-super-admin
        ;;
esac
