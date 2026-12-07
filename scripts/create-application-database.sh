#!/usr/bin/env bash
# Create the dedicated Galeri Sekolah PostgreSQL role/database.
# The generated password is stored only in a root-only file and is never printed.
set -Eeuo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "ERROR: run as root." >&2
    exit 1
fi

for cmd in runuser psql openssl; do
    command -v "$cmd" >/dev/null 2>&1 || {
        echo "ERROR: required command not found: $cmd" >&2
        exit 1
    }
done

systemctl is-active --quiet postgresql || {
    echo "ERROR: PostgreSQL service is not active." >&2
    exit 1
}

DB_NAME="galeri_sekolah"
DB_ROLE="galeri_app"
SECRET_FILE="/root/galeri-sekolah-db.env"

if [[ -e "$SECRET_FILE" ]]; then
    echo "ERROR: $SECRET_FILE already exists."
    echo "Refusing to overwrite existing credentials. Inspect it manually first."
    exit 1
fi

ROLE_EXISTS="$(runuser -u postgres -- psql -XAtqc \
    "SELECT 1 FROM pg_roles WHERE rolname = '$DB_ROLE'")"
DB_EXISTS="$(runuser -u postgres -- psql -XAtqc \
    "SELECT 1 FROM pg_database WHERE datname = '$DB_NAME'")"

if [[ "$ROLE_EXISTS" == "1" || "$DB_EXISTS" == "1" ]]; then
    echo "ERROR: role or database already exists; refusing to modify it."
    echo "Role exists: ${ROLE_EXISTS:-0}; database exists: ${DB_EXISTS:-0}"
    exit 1
fi

DB_PASSWORD="$(openssl rand -hex 32)"

umask 077
cat > "$SECRET_FILE" <<EOF
# Root-only bootstrap credentials for Galeri Sekolah.
# Transfer these values to the Laravel .env during deployment.
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=$DB_NAME
DB_USERNAME=$DB_ROLE
DB_PASSWORD=$DB_PASSWORD
EOF
chmod 600 "$SECRET_FILE"

echo "Creating least-privilege application role..."
runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 \
    --set=app_password="$DB_PASSWORD" <<'SQL'
SELECT format(
    'CREATE ROLE galeri_app LOGIN PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION',
    :'app_password'
)
\gexec
SQL

echo "Creating application database..."
runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 <<'SQL'
CREATE DATABASE galeri_sekolah
    OWNER galeri_app
    ENCODING 'UTF8';
SQL

echo "Testing application credentials over localhost..."
PGPASSWORD="$DB_PASSWORD" psql \
    -h 127.0.0.1 \
    -p 5432 \
    -U "$DB_ROLE" \
    -d "$DB_NAME" \
    -X -v ON_ERROR_STOP=1 \
    -c "SELECT current_user, current_database();"

unset DB_PASSWORD
echo
echo "DATABASE READY"
echo "Database: $DB_NAME"
echo "Role: $DB_ROLE"
echo "Credentials saved to: $SECRET_FILE"
echo "Permissions: $(stat -c '%a %U:%G' "$SECRET_FILE")"
echo "The password was not printed. Do not upload this file to GitHub or share it."
