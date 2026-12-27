#!/usr/bin/env bash
set -Eeuo pipefail
set +x
umask 077

if [[ "$EUID" -ne 0 ]]; then
    echo "ERROR: run this installer as root." >&2
    exit 1
fi

APP_DIR="$(cd "$(dirname "\${BASH_SOURCE[0]}")/.." && pwd)"
APP_RUNTIME_USER="\${APP_RUNTIME_USER:-www-data}"
PHP_BIN="$(command -v php)"
UNIT_DIR="/etc/systemd/system"

if [[ ! "$APP_RUNTIME_USER" =~ ^[a-z_][a-z0-9_-]*[$]?$ ]] || ! id "$APP_RUNTIME_USER" >/dev/null 2>&1; then
    echo "ERROR: APP_RUNTIME_USER is invalid or does not exist: $APP_RUNTIME_USER" >&2
    exit 1
fi

if ! command -v systemctl >/dev/null 2>&1 || ! systemctl show-environment >/dev/null 2>&1; then
    echo "ERROR: systemd is not available or not running." >&2
    exit 1
fi

for required in \
    "$APP_DIR/artisan" \
    "$APP_DIR/app/Console/Commands/MonitorServerStorage.php" \
    "$APP_DIR/ops/systemd/galeri-storage-monitor.service" \
    "$APP_DIR/ops/systemd/galeri-storage-monitor.timer"; do
    if [[ ! -f "$required" ]]; then
        echo "ERROR: required project file is missing: $required" >&2
        exit 1
    fi
done

echo "===== PREFLIGHT AS $APP_RUNTIME_USER ====="
runuser -u "$APP_RUNTIME_USER" -- "$PHP_BIN" "$APP_DIR/artisan" server:storage-monitor --no-interaction

TMP_DIR="$(mktemp -d)"
cleanup() {
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT

sed \
    -e "s|__APP_DIR__|$APP_DIR|g" \
    -e "s|__PHP_BIN__|$PHP_BIN|g" \
    -e "s|__APP_RUNTIME_USER__|$APP_RUNTIME_USER|g" \
    "$APP_DIR/ops/systemd/galeri-storage-monitor.service" \
    > "$TMP_DIR/galeri-storage-monitor.service"

install -o root -g root -m 0644 \
    "$TMP_DIR/galeri-storage-monitor.service" \
    "$UNIT_DIR/galeri-storage-monitor.service"

install -o root -g root -m 0644 \
    "$APP_DIR/ops/systemd/galeri-storage-monitor.timer" \
    "$UNIT_DIR/galeri-storage-monitor.timer"

systemctl daemon-reload
systemctl enable --now galeri-storage-monitor.timer
systemctl start galeri-storage-monitor.service

echo
echo "===== TIMER STATUS ====="
systemctl status galeri-storage-monitor.timer --no-pager

echo
echo "===== RECENT CHECK LOG ====="
journalctl -u galeri-storage-monitor.service -n 10 --no-pager
