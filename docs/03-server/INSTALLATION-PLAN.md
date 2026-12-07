# Server Installation Plan

This is an ordered installation plan. Execute each stage only after reviewing the preflight output. Commands may be adjusted to the actual server state.

## Stage 0 — Confirm baseline

- Complete Debian 13 installation.
- Confirm hostname, administrator account, sudo, SSH, time zone, CPU, RAM, disk, DNS, and outbound network.
- Run `scripts/server-preflight.sh`.
- Save the output privately for operations; do not commit host-specific output if it contains network details.

## Stage 1 — Patch Debian

```bash
sudo apt update
sudo apt full-upgrade
sudo reboot
```

After reboot, run the preflight script again.

## Stage 2 — Install the application runtime

Debian 13 (trixie) provides PHP 8.4. Laravel 13 requires PHP 8.3 or newer and supports PHP 8.3–8.5 according to current Laravel release documentation.

Use Debian's packaged PHP 8.4 runtime unless a verified compatibility issue requires another approach.

Candidate packages (confirm availability with `apt-cache policy` before installing):

```bash
sudo apt install -y \
  nginx git curl unzip ca-certificates gnupg lsb-release \
  php8.4-cli php8.4-fpm php8.4-pgsql \
  php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-bcmath php8.4-intl \
  php8.4-gd php8.4-opcache php8.4-readline
```

The final PHP extension list must be reconciled with Laravel, Composer packages, and the selected image-processing integration. Avoid installing unused extensions.

## Stage 3 — Composer

Install Composer using the official Composer installation procedure and verify its installer signature. Do not download and execute an unchecked installer.

Verify:

```bash
php -v
php -m
composer --version
```

## Stage 4 — PostgreSQL

Install PostgreSQL from Debian's supported repositories after verifying the package version:

```bash
apt-cache policy postgresql
sudo apt install -y postgresql postgresql-client
sudo systemctl enable --now postgresql
sudo -u postgres psql -c 'SELECT version();'
```

Database requirements:
- Listen on localhost only unless a separately reviewed private network design requires otherwise.
- Create a dedicated application role and database.
- Do not use the PostgreSQL superuser from Laravel.
- Use a strong random database password.
- Back up database data to a location outside this VM.

## Stage 5 — Application directory and Nginx

Suggested application root:

```text
/var/www/galeri-sekolah/
  current/
  releases/
  shared/
    .env
    storage/
```

The web document root must be Laravel's `public/` directory only. Never expose the project root, `.env`, vendor files, or storage originals.

For Tunnel ingress, Nginx can bind to loopback, for example `127.0.0.1:8080`. The exact server block will be committed after the application hostname and deployment path are confirmed.

## Stage 6 — Cloudflare Tunnel

Create a named Tunnel in the Cloudflare dashboard. Install `cloudflared` using Cloudflare's official Debian/Ubuntu package repository or the dashboard-provided instructions.

Important:
- Treat the Tunnel token/credentials as secrets.
- Store credentials outside Git with restrictive permissions.
- Route the public hostname to the loopback Nginx origin.
- Do not expose the origin web server directly to the public internet.
- Keep SSH access separate from web ingress.
- Do not paste the Tunnel token into terminal transcripts or chat.

## Stage 7 — Laravel project

Create the Laravel application only after PHP, Composer, PostgreSQL, and the application hostname are confirmed.

Initial direction:
- Laravel 13 with a supported PHP version.
- PostgreSQL connection.
- Blade + Tailwind CSS.
- Queue-based media processing.
- S3-compatible filesystem integration for R2.
- Separate private original and derivative object paths.

Do not hand-write a partial Laravel framework skeleton in the repository. Generate the application using Composer/Laravel tooling, commit the resulting dependency manifests and scaffold, and review generated files before deployment.

## Stage 8 — Media tools

Install and verify libvips and FFmpeg after the app runtime is stable:

```bash
sudo apt-cache policy libvips-tools ffmpeg
```

Review candidate package versions before installation. Processing must run in a bounded queue worker with a dedicated temporary directory and disk-space checks.

## Stage 9 — Validation gates

Before moving to the next stage:
- Record installed versions.
- Verify services start after reboot.
- Verify PostgreSQL is not publicly exposed.
- Verify Nginx is reachable only as intended.
- Verify Tunnel ingress works.
- Verify Laravel health endpoint.
- Verify queue jobs run and recover after failure.
- Verify no secrets or media are tracked by Git.
