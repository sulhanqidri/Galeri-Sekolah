#!/usr/bin/env bash
# Read-only preflight inspection for Galeri Sekolah.
# This script does not install packages or change server configuration.

set -u

section() {
    printf '\n===== %s =====\n' "$1"
}

section "OPERATING SYSTEM"
if [ -r /etc/os-release ]; then
    . /etc/os-release
    printf 'PRETTY_NAME=%s\n' "${PRETTY_NAME:-unknown}"
    printf 'VERSION_CODENAME=%s\n' "${VERSION_CODENAME:-unknown}"
else
    echo "Cannot read /etc/os-release"
fi

section "HOST"
hostnamectl 2>/dev/null | sed -n '1,8p' || hostname

section "CPU"
nproc 2>/dev/null || true
if command -v lscpu >/dev/null 2>&1; then
    lscpu | grep -E '^(Architecture|CPU\(s\)|Model name|Thread\(s\) per core|Core\(s\) per socket|Socket\(s\)):' || true
fi

section "MEMORY AND SWAP"
free -h 2>/dev/null || true
if command -v swapon >/dev/null 2>&1; then
    swapon --show 2>/dev/null || true
fi

section "FILESYSTEMS"
df -hT 2>/dev/null || true
if command -v lsblk >/dev/null 2>&1; then
    lsblk -o NAME,SIZE,TYPE,FSTYPE,MOUNTPOINTS 2>/dev/null || true
fi

section "TIME"
date -Is 2>/dev/null || date
timedatectl 2>/dev/null | sed -n '1,10p' || true

section "NETWORK SUMMARY"
ip -brief address 2>/dev/null || true
ip route 2>/dev/null || true

section "DNS AND HTTPS CONNECTIVITY"
getent hosts deb.debian.org 2>/dev/null || true
if command -v curl >/dev/null 2>&1; then
    curl -I --connect-timeout 5 --max-time 10 https://deb.debian.org 2>/dev/null | head -n 5 || true
else
    echo "curl is not installed"
fi

section "INSTALLED TOOL VERSIONS"
for cmd in nginx php composer psql git curl cloudflared ffmpeg vipsthumbnail; do
    if command -v "$cmd" >/dev/null 2>&1; then
        printf '[FOUND] %s: ' "$cmd"
        case "$cmd" in
            php) php -v 2>/dev/null | head -n 1 ;;
            psql) psql --version 2>/dev/null ;;
            ffmpeg) ffmpeg -version 2>/dev/null | head -n 1 ;;
            cloudflared) cloudflared --version 2>/dev/null ;;
            *) command -v "$cmd" ;;
        esac
    else
        printf '[NOT FOUND] %s\n' "$cmd"
    fi
done

section "SERVICE STATUS"
for service in nginx postgresql php8.4-fpm cloudflared; do
    if command -v systemctl >/dev/null 2>&1; then
        state="$(systemctl is-active "$service" 2>/dev/null || true)"
        printf '%-18s %s\n' "$service" "${state:-unknown}"
    fi
done

section "LISTENING TCP PORTS"
if command -v ss >/dev/null 2>&1; then
    ss -lnt 2>/dev/null || true
fi

section "PREFLIGHT COMPLETE"
echo "No packages or configuration were changed."
