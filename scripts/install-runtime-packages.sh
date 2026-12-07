#!/usr/bin/env bash
# Install the initial PHP/PostgreSQL runtime from Debian 13 repositories.
# Nginx, Node.js, Cloudflare Tunnel, FFmpeg, and libvips are intentionally
# deferred to later, separately reviewed steps.
set -Eeuo pipefail

if [[ "${EUID}" -ne 0 ]]; then
    echo "ERROR: run this script as root." >&2
    exit 1
fi

if [[ ! -r /etc/os-release ]]; then
    echo "ERROR: cannot identify operating system." >&2
    exit 1
fi

# shellcheck disable=SC1091
source /etc/os-release

if [[ "${ID:-}" != "debian" || "${VERSION_CODENAME:-}" != "trixie" ]]; then
    echo "ERROR: this script targets Debian 13 (trixie) only." >&2
    echo "Detected: ${PRETTY_NAME:-unknown}" >&2
    exit 1
fi

packages=(
    ca-certificates
    openssl
    curl
    git
    unzip
    composer
    postgresql
    postgresql-client
    php8.4-cli
    php8.4-fpm
    php8.4-pgsql
    php8.4-mbstring
    php8.4-xml
    php8.4-curl
    php8.4-zip
    php8.4-bcmath
    php8.4-intl
    php8.4-gd
    php8.4-opcache
)

echo "Galeri Sekolah runtime installation"
echo "OS: ${PRETTY_NAME}"
echo "Packages:"
printf ' - %s\n' "${packages[@]}"
echo
echo "Nginx, Node.js, cloudflared, FFmpeg, and libvips are NOT installed by this script."
echo "Nginx is deferred so its origin can be configured to listen on loopback before service exposure."
echo

read -r -p "Continue with Debian package installation? [y/N] " answer
if [[ ! "${answer}" =~ ^([yY]|[yY][eE][sS])$ ]]; then
    echo "Cancelled; no packages were installed."
    exit 0
fi

export DEBIAN_FRONTEND=noninteractive
apt-get update

for package in "${packages[@]}"; do
    candidate="$(apt-cache policy "$package" | awk '/Candidate:/ {print $2; exit}')"
    if [[ -z "$candidate" || "$candidate" == "(none)" ]]; then
        echo "ERROR: no Debian package candidate available for: $package" >&2
        exit 1
    fi
done

apt-get install -y --no-install-recommends "${packages[@]}"

systemctl enable --now postgresql
systemctl enable --now php8.4-fpm

echo
echo "===== RUNTIME VERSIONS ====="
php -v | head -n 2
composer --version
psql --version

echo
echo "===== REQUIRED PHP EXTENSIONS ====="
php -r '
$loaded = array_map("strtolower", get_loaded_extensions());
$required = [
    "ctype", "curl", "dom", "fileinfo", "filter", "hash",
    "mbstring", "openssl", "pcre", "pdo", "pdo_pgsql",
    "session", "tokenizer", "xml", "bcmath", "intl", "gd", "zip",
];
$missing = array_values(array_diff($required, $loaded));
foreach ($required as $extension) {
    printf("[%s] %s\n", in_array($extension, $loaded, true) ? "OK" : "MISSING", $extension);
}
if ($missing !== []) {
    fwrite(STDERR, "Missing PHP extensions: " . implode(", ", $missing) . PHP_EOL);
    exit(1);
}
'

echo
echo "===== SERVICE STATUS ====="
systemctl --no-pager --full is-active postgresql php8.4-fpm

echo
echo "===== POSTGRESQL LISTEN ADDRESS ====="
runuser -u postgres -- psql -XAtqc "SHOW listen_addresses; SHOW port;"

echo
echo "===== TCP LISTENERS ====="
ss -lnt

echo
echo "Runtime installation completed."
echo "Nginx has not been installed or exposed."
