#!/usr/bin/env bash
set -Eeuo pipefail
set +x
umask 077

APP_SECRET="/root/galeri-sekolah-db.env"
MIGRATOR_SECRET="/root/galeri-sekolah-migrator.env"
BACKUP="/root/galeri_sekolah-pre-role-split-20261209.dump"

DB_NAME="galeri_sekolah"
APP_ROLE="galeri_app"
OWNER_ROLE="galeri_owner"
MIGRATOR_ROLE="galeri_migrator"

EXPECTED_BACKUP_SHA="b0396232082edef0bdaf4fde7f4d2127b8710ec0040ff85f1046180885b3c837"

MODE="${1:---check}"
if [[ "$MODE" != "--check" && "$MODE" != "--apply" ]]; then
    echo "Usage: $0 [--check|--apply]" >&2
    exit 2
fi

if [[ "$EUID" -ne 0 ]]; then
    echo "ERROR: run as root." >&2
    exit 1
fi

for cmd in psql pg_restore sha256sum openssl runuser flock; do
    command -v "$cmd" >/dev/null 2>&1 || {
        echo "ERROR: command not found: $cmd" >&2
        exit 1
    }
done

LOCK_FILE="/run/lock/galeri-db-role-provision.lock"
exec 9>"$LOCK_FILE"
flock -n 9 || {
    echo "ERROR: another provisioning process is running." >&2
    exit 1
}

[[ -f "$APP_SECRET" && ! -L "$APP_SECRET" ]] || {
    echo "ERROR: application credential file missing or unsafe." >&2
    exit 1
}

[[ "$(stat -c '%u:%a' "$APP_SECRET")" == "0:600" ]] || {
    echo "ERROR: application credential file must be root-owned mode 600." >&2
    exit 1
}

[[ -f "$BACKUP" && ! -L "$BACKUP" ]] || {
    echo "ERROR: verified production backup not found." >&2
    exit 1
}

[[ "$(stat -c '%u:%a' "$BACKUP")" == "0:600" ]] || {
    echo "ERROR: backup must be root-owned mode 600." >&2
    exit 1
}

printf '%s  %s\n' "$EXPECTED_BACKUP_SHA" "$BACKUP" |
    sha256sum --check --status || {
        echo "ERROR: backup checksum mismatch." >&2
        exit 1
    }

pg_restore --list "$BACKUP" >/dev/null

set +x
source "$APP_SECRET"

if [[ "${DB_HOST:-}" != "127.0.0.1" ||
      "${DB_PORT:-}" != "5432" ||
      "${DB_DATABASE:-}" != "$DB_NAME" ||
      "${DB_USERNAME:-}" != "$APP_ROLE" ||
      -z "${DB_PASSWORD:-}" ]]; then
    echo "ERROR: unexpected application database credentials." >&2
    exit 1
fi

if [[ -e "$MIGRATOR_SECRET" || -L "$MIGRATOR_SECRET" ]]; then
    echo "ERROR: migrator credential file already exists. Manual inspection required." >&2
    exit 1
fi

systemctl is-active --quiet postgresql || {
    echo "ERROR: PostgreSQL is not active." >&2
    exit 1
}

DB_STATE="$(
    runuser -u postgres -- psql -XAt -F '|' -v ON_ERROR_STOP=1 -c "
    SELECT
        pg_get_userbyid(datdba),
        (SELECT rolcanlogin FROM pg_roles WHERE rolname = '$APP_ROLE'),
        (SELECT rolsuper FROM pg_roles WHERE rolname = '$APP_ROLE'),
        (SELECT rolcreatedb FROM pg_roles WHERE rolname = '$APP_ROLE'),
        (SELECT rolcreaterole FROM pg_roles WHERE rolname = '$APP_ROLE'),
        (SELECT rolreplication FROM pg_roles WHERE rolname = '$APP_ROLE'),
        (SELECT rolbypassrls FROM pg_roles WHERE rolname = '$APP_ROLE')
    FROM pg_database
    WHERE datname = '$DB_NAME';
    "
)"

EXPECTED_DB_STATE="galeri_app|t|f|f|f|f|f"

if [[ "$DB_STATE" != "$EXPECTED_DB_STATE" ]]; then
    echo "ERROR: production database or galeri_app role state differs from audited baseline." >&2
    echo "Observed: $DB_STATE" >&2
    exit 1
fi

TEST_DB_OWNER="$(
    runuser -u postgres -- psql -XAt -v ON_ERROR_STOP=1 -c "
    SELECT pg_get_userbyid(datdba)
    FROM pg_database
    WHERE datname = 'galeri_sekolah_test';
    "
)"

if [[ "$TEST_DB_OWNER" != "$APP_ROLE" ]]; then
    echo "ERROR: testing database owner differs from audited baseline." >&2
    echo "Observed owner: $TEST_DB_OWNER" >&2
    exit 1
fi

ROLE_COUNT="$(
    runuser -u postgres -- psql -XAt -v ON_ERROR_STOP=1 -c "
    SELECT count(*)
    FROM pg_roles
    WHERE rolname IN ('$OWNER_ROLE', '$MIGRATOR_ROLE');
    "
)"

if [[ "$ROLE_COUNT" != "0" ]]; then
    echo "ERROR: one or both target roles already exist. Manual inspection required." >&2
    exit 1
fi

VERSION_NUM="$(
    runuser -u postgres -- psql -XAt -v ON_ERROR_STOP=1 -c \
        "SHOW server_version_num"
)"

if (( VERSION_NUM < 160000 )); then
    echo "ERROR: PostgreSQL 16 or newer is required for membership options." >&2
    exit 1
fi

echo "===== PROVISIONING PREFLIGHT PASSED ====="
echo "Database: $DB_NAME"
echo "Existing runtime role: $APP_ROLE"
echo "Planned owner role: $OWNER_ROLE (NOLOGIN)"
echo "Planned migrator role: $MIGRATOR_ROLE (LOGIN, NOINHERIT)"
echo "Membership: SET TRUE, INHERIT FALSE"
echo "Backup checksum: verified"
echo "Existing database ownership: unchanged"

if [[ "$MODE" == "--check" ]]; then
    echo
    echo "CHECK ONLY: no roles or credentials were created."
    exit 0
fi

MIGRATOR_PASSWORD="$(openssl rand -hex 32)"
TEMP_SECRET="$(mktemp /root/.galeri-migrator-secret.XXXXXX)"

OWNER_MARKER="managed-by:galeri-provision-v1:owner"
MIGRATOR_MARKER="managed-by:galeri-provision-v1:migrator"
SUCCESS=0

cleanup() {
    local rc=$?
    local ROLE_MARKERS=""

    set +e

    if (( rc != 0 && SUCCESS == 0 )); then
        echo
        echo "Provisioning failed. Inspecting provisioning markers."

        # Remove published credentials only if they are the same
        # inode as the temporary secret created by this run.
        if [[ -n "${TEMP_SECRET:-}" &&
              -e "$TEMP_SECRET" &&
              -e "$MIGRATOR_SECRET" &&
              "$TEMP_SECRET" -ef "$MIGRATOR_SECRET" ]]; then
            rm -f "$MIGRATOR_SECRET"
        fi

        ROLE_MARKERS="$(
            runuser -u postgres -- psql -XAt -v ON_ERROR_STOP=1 -c "
            SELECT
                COALESCE(
                    (SELECT shobj_description(oid, 'pg_authid')
                     FROM pg_roles WHERE rolname = '$OWNER_ROLE'), ''
                )
                || '|'
                || COALESCE(
                    (SELECT shobj_description(oid, 'pg_authid')
                     FROM pg_roles WHERE rolname = '$MIGRATOR_ROLE'), ''
                );
            " 2>/dev/null
        )" || ROLE_MARKERS=""

        if [[ "$ROLE_MARKERS" == "$OWNER_MARKER|$MIGRATOR_MARKER" ]]; then
            echo "Both roles have matching provisioning markers."
            echo "Attempting transactional role cleanup."

            if ! runuser -u postgres -- psql -X -v ON_ERROR_STOP=1 <<SQL
BEGIN;
REVOKE CONNECT ON DATABASE $DB_NAME FROM $MIGRATOR_ROLE;
REVOKE $OWNER_ROLE FROM $MIGRATOR_ROLE;
DROP ROLE $MIGRATOR_ROLE;
DROP ROLE $OWNER_ROLE;
COMMIT;
SQL
            then
                echo "WARNING: automatic role cleanup failed."
                echo "Manual PostgreSQL inspection is required."
            fi
        else
            echo "Role markers absent or mismatched."
            echo "No automatic role deletion attempted."
            echo "Manual inspection is required."
        fi
    fi

    [[ -z "${TEMP_SECRET:-}" ]] || rm -f "$TEMP_SECRET"
    unset DB_PASSWORD MIGRATOR_PASSWORD
}
trap cleanup EXIT

cat > "$TEMP_SECRET" <<EOF
# Root-only migrator credentials for Galeri Sekolah.
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=galeri_sekolah
DB_MIGRATOR_USERNAME=galeri_migrator
DB_MIGRATOR_PASSWORD=$MIGRATOR_PASSWORD
DB_OWNER_ROLE=galeri_owner
EOF

chmod 600 "$TEMP_SECRET"

echo
echo "===== CREATE POSTGRESQL ROLES ====="

runuser -u postgres -- env \
    OWNER_ROLE="$OWNER_ROLE" \
    MIGRATOR_ROLE="$MIGRATOR_ROLE" \
    MIGRATOR_PASSWORD="$MIGRATOR_PASSWORD" \
    DB_NAME="$DB_NAME" \
    psql -X -v ON_ERROR_STOP=1 --single-transaction <<'SQL'
\getenv owner_role OWNER_ROLE
\getenv migrator_role MIGRATOR_ROLE
\getenv migrator_password MIGRATOR_PASSWORD
\getenv db_name DB_NAME

SELECT format(
    'CREATE ROLE %I NOLOGIN NOINHERIT NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
    :'owner_role'
) \gexec

SELECT format(
    'CREATE ROLE %I LOGIN NOINHERIT PASSWORD %L NOSUPERUSER NOCREATEDB NOCREATEROLE NOREPLICATION NOBYPASSRLS',
    :'migrator_role',
    :'migrator_password'
) \gexec

SELECT format(
    'GRANT %I TO %I WITH INHERIT FALSE, SET TRUE',
    :'owner_role',
    :'migrator_role'
) \gexec

SELECT format(
    'COMMENT ON ROLE %I IS %L',
    :'owner_role',
    'managed-by:galeri-provision-v1:owner'
) \gexec

SELECT format(
    'COMMENT ON ROLE %I IS %L',
    :'migrator_role',
    'managed-by:galeri-provision-v1:migrator'
) \gexec

SELECT format(
    'GRANT CONNECT ON DATABASE %I TO %I',
    :'db_name',
    :'migrator_role'
) \gexec
SQL

ROLES_CREATED=1

echo
echo "===== PUBLISH ROOT-ONLY MIGRATOR CREDENTIAL ====="

ln "$TEMP_SECRET" "$MIGRATOR_SECRET"
chmod 600 "$MIGRATOR_SECRET"

echo
echo "===== VERIFY ROLE SWITCH OVER TCP ====="

IDENTITY="$(
    PGOPTIONS="-c role=$OWNER_ROLE" \
    PGPASSWORD="$MIGRATOR_PASSWORD" \
    psql -h 127.0.0.1 -p 5432 \
        -U "$MIGRATOR_ROLE" \
        -d "$DB_NAME" \
        -X -At -F '|' \
        -v ON_ERROR_STOP=1 \
        -c "SELECT session_user, current_user"
)"

if [[ "$IDENTITY" != "$MIGRATOR_ROLE|$OWNER_ROLE" ]]; then
    echo "ERROR: migrator role switch verification failed." >&2
    exit 1
fi

MEMBERSHIP="$(
    runuser -u postgres -- psql -XAt -F '|' -v ON_ERROR_STOP=1 -c "
    SELECT
        pg_has_role('$MIGRATOR_ROLE', '$OWNER_ROLE', 'SET'),
        pg_has_role('$MIGRATOR_ROLE', '$OWNER_ROLE', 'USAGE');
    "
)"

if [[ "$MEMBERSHIP" != "t|f" ]]; then
    echo "ERROR: expected SET=TRUE and inherited privileges=FALSE." >&2
    exit 1
fi

echo "session_user = $MIGRATOR_ROLE"
echo "current_user = $OWNER_ROLE"
echo "Membership SET = true"
echo "Membership INHERIT = false"

SUCCESS=1

echo
echo "===== ROLE PROVISIONING COMPLETED ====="
echo "Credential file: $MIGRATOR_SECRET"
echo "Permissions: $(stat -c '%a %U:%G' "$MIGRATOR_SECRET")"
echo "Database ownership has NOT been changed."
echo "Runtime privileges have NOT been changed."
