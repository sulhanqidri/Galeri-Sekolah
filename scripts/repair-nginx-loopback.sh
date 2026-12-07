#!/usr/bin/env bash
# Repair the duplicate try_files directive in the Galeri Sekolah Nginx site.
# Creates a timestamped backup and only starts Nginx after nginx -t passes.
set -Eeuo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "ERROR: run as root." >&2
    exit 1
fi

SITE="/etc/nginx/sites-available/galeri-sekolah"

if [[ ! -f "$SITE" ]]; then
    echo "ERROR: Nginx site file not found: $SITE" >&2
    exit 1
fi

if ! command -v nginx >/dev/null 2>&1; then
    echo "ERROR: Nginx executable not found." >&2
    exit 1
fi

BACKUP="${SITE}.bak.$(date +%Y%m%d%H%M%S)"
cp -a "$SITE" "$BACKUP"
echo "Backup created: $BACKUP"

python3 - "$SITE" <<'PY'
from pathlib import Path
import sys

path = Path(sys.argv[1])
text = path.read_text()

old = r"""    location ~ \.php$ {
        try_files $uri =404;
        include snippets/fastcgi-php.conf;"""

new = r"""    location ~ \.php$ {
        # Debian's fastcgi-php.conf already defines the PHP script try_files check.
        include snippets/fastcgi-php.conf;"""

count = text.count(old)
if count != 1:
    print(
        f"ERROR: expected exactly one duplicate PHP block to patch; found {count}.",
        file=sys.stderr,
    )
    sys.exit(2)

path.write_text(text.replace(old, new, 1))
print("Removed the redundant try_files directive from the PHP location.")
PY

echo
echo "===== NGINX CONFIGURATION TEST ====="
if ! nginx -t; then
    echo "ERROR: Nginx configuration test failed. Restoring backup." >&2
    cp -a "$BACKUP" "$SITE"
    nginx -t || true
    exit 1
fi

echo
echo "===== ENABLE AND START NGINX ====="
systemctl enable --now nginx
systemctl --no-pager --full is-active nginx

echo
echo "===== LOOPBACK LISTENERS ====="
ss -lnt | grep -E '127\.0\.0\.1:8080|\[::1\]:8080' || {
    echo "ERROR: expected loopback listener not found." >&2
    exit 1
}

echo
echo "===== CHECK NO ALL-INTERFACE WEB LISTENER ====="
if ss -lnt | grep -E '0\.0\.0\.0:(80|8080)|\[::\]:(80|8080)' >/dev/null; then
    echo "ERROR: unexpected all-interface web listener detected." >&2
    ss -lnt
    exit 1
fi

echo
echo "NGINX REPAIR PASSED."
echo "Origin: http://127.0.0.1:8080"
echo "Backup: $BACKUP"
echo "Do not expose port 8080 through a router or firewall."
