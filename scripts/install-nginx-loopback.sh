#!/usr/bin/env bash
# Install Nginx with an origin bound only to loopback for Cloudflare Tunnel.
set -Eeuo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "ERROR: run as root." >&2
    exit 1
fi

source /etc/os-release
if [[ "${ID:-}" != "debian" || "${VERSION_CODENAME:-}" != "trixie" ]]; then
    echo "ERROR: this script targets Debian 13 (trixie) only." >&2
    exit 1
fi

SITE="/etc/nginx/sites-available/galeri-sekolah"
ENABLED="/etc/nginx/sites-enabled/galeri-sekolah"
APP_PUBLIC="/var/www/galeri-sekolah/public"
POLICY="/usr/sbin/policy-rc.d"
POLICY_CREATED=0

if [[ -e "$SITE" || -e "$ENABLED" ]]; then
    echo "ERROR: Galeri Nginx site configuration already exists; refusing to overwrite." >&2
    exit 1
fi

if [[ -e "$POLICY" ]]; then
    echo "ERROR: $POLICY already exists. Inspect it before proceeding." >&2
    exit 1
fi

cleanup() {
    if [[ "$POLICY_CREATED" == "1" ]]; then
        rm -f "$POLICY"
    fi
}
trap cleanup EXIT

# Prevent package installation hooks from starting Nginx with its default
# all-interface listener before the loopback-only site is configured.
cat > "$POLICY" <<'EOF'
#!/bin/sh
exit 101
EOF
chmod 755 "$POLICY"
POLICY_CREATED=1

export DEBIAN_FRONTEND=noninteractive
apt-get update
apt-get install -y --no-install-recommends nginx

cleanup
POLICY_CREATED=0
trap - EXIT

systemctl stop nginx 2>/dev/null || true
systemctl disable nginx 2>/dev/null || true

install -d -o root -g www-data -m 0755 "$APP_PUBLIC"

cat > "$SITE" <<'NGINX'
server {
    listen 127.0.0.1:8080 default_server;
    listen [::1]:8080 default_server;
    server_name _;

    root /var/www/galeri-sekolah/public;
    index index.php;
    charset utf-8;
    server_tokens off;

    # Browser uploads go directly to R2; app endpoints should remain small.
    client_max_body_size 2m;

    access_log /var/log/nginx/galeri-access.log;
    error_log  /var/log/nginx/galeri-error.log warn;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico {
        access_log off;
        log_not_found off;
    }

    location = /robots.txt {
        access_log off;
        log_not_found off;
    }

    location ~ \.php$ {
        # Debian's fastcgi-php.conf already defines the PHP script try_files check.
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_read_timeout 60s;
    }

    # Deny hidden files, environment files, logs, dumps, and backups.
    location ~ /\.(?!well-known).* {
        deny all;
    }

    location ~* \.(?:env|log|sql|dump|bak|old|ini|conf|dist)$ {
        deny all;
    }
}
NGINX

ln -s "$SITE" "$ENABLED"
rm -f /etc/nginx/sites-enabled/default

nginx -t
systemctl enable --now php8.4-fpm nginx

echo
echo "===== NGINX SERVICE ====="
systemctl --no-pager --full is-active nginx

echo
echo "===== LOOPBACK LISTENERS ====="
ss -lnt | grep -E '127\.0\.0\.1:8080|\[::1\]:8080' || {
    echo "ERROR: loopback listener was not found." >&2
    exit 1
}

echo
echo "===== CHECK WEB PORTS ARE NOT LISTENING ON ALL INTERFACES ====="
if ss -lnt | grep -E '0\.0\.0\.0:(80|8080)|\[::\]:(80|8080)' >/dev/null; then
    echo "ERROR: unexpected all-interface web listener detected." >&2
    ss -lnt
    exit 1
fi

echo
echo "Nginx configured on loopback only: http://127.0.0.1:8080"
echo "Laravel application is not deployed yet; HTTP response may be 403/404 until then."
echo "Do not expose port 8080 through a router or firewall."
