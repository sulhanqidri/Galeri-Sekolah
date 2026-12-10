#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CODE_GROUP="${APP_CODE_GROUP:-www-data}"

if ! getent group "$CODE_GROUP" >/dev/null; then
    echo "ERROR: group '$CODE_GROUP' does not exist." >&2
    exit 1
fi

cd "$ROOT"

for directory in app config database resources routes; do
    if [ -d "$directory" ]; then
        chgrp -R "$CODE_GROUP" "$directory"
        find "$directory" -type d -exec chmod 2750 {} +
        find "$directory" -type f -exec chmod 640 {} +
    fi
done

for file in bootstrap/app.php bootstrap/providers.php; do
    if [ -f "$file" ]; then
        chgrp "$CODE_GROUP" "$file"
        chmod 640 "$file"
    fi
done

echo "Source permissions updated for group: $CODE_GROUP"
echo "bootstrap/cache and storage were intentionally left unchanged."
