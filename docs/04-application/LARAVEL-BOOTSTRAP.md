# Laravel 13 Bootstrap on Debian 13

## Current server facts

The operator verified:
- Debian 13 (trixie).
- PHP 8.4.28 and Composer 2.8.8.
- Required Laravel PHP extensions including `pdo_pgsql`.
- PostgreSQL database `galeri_sekolah` and role `galeri_app`.
- Nginx active on loopback only at `127.0.0.1:8080` and `[::1]:8080`.
- The Nginx root points to `/var/www/galeri-sekolah/public`.

Laravel 13 requires PHP 8.3 or newer. The official Laravel Vite documentation supports Node.js 16+; Debian 13's available Node.js 20.19.2 meets that minimum.

## Important source-of-truth layout

The Git working tree must be moved from `/root/Galeri-Sekolah` to `/var/www/galeri-sekolah`. This keeps the repository and web application in one source-controlled project while allowing Nginx to read the public directory without granting access to /root.

## Stage A — Install Node.js and npm

Check candidates first:

```bash
apt-cache policy nodejs npm
```

The operator's inspected Debian candidate was Node.js 20.19.2 and npm 9.2.0. Install from Debian repositories:

```bash
apt install -y nodejs npm
node --version
npm --version
```

## Stage B — Move the Git working tree into the web application parent

Run these checks as root. Do not proceed if the placeholder contains files other than the empty `public` directory, or if the target already contains a Git repository.

```bash
test -d /root/Galeri-Sekolah/.git
test -d /var/www/galeri-sekolah/public
test ! -e /var/www/galeri-sekolah/.git
test -z "$(find /var/www/galeri-sekolah/public -mindepth 1 -print -quit)"
test -z "$(find /var/www/galeri-sekolah -mindepth 1 -maxdepth 1 ! -name public -print -quit)"
```

If all checks pass:

```bash
PLACEHOLDER="/var/www/galeri-sekolah-placeholder-$(date +%Y%m%d%H%M%S)"
mv /var/www/galeri-sekolah "$PLACEHOLDER"
mv /root/Galeri-Sekolah /var/www/galeri-sekolah
cd /var/www/galeri-sekolah
git status --short
git branch --show-current
```

Keep the placeholder backup until the Laravel site passes its local smoke test.

## Stage C — Bootstrap the Laravel application

The script must be run from the moved repository and only on the intended feature branch:

```bash
cd /var/www/galeri-sekolah
git pull --ff-only origin feature/phase-1-foundation
bash scripts/bootstrap-laravel-project.sh
```

The script:
- Requires a clean Git working tree and the expected feature branch.
- Creates the Laravel 13 scaffold in a temporary directory.
- Preserves this repository's `.git`, README, .gitignore, docs, and scripts.
- Creates the local `.env` from `.env.example`.
- Reads the root-only database credential file without displaying the password.
- Configures production mode, PostgreSQL, file cache/session, and database queue.
- Installs Composer and npm dependencies.
- Builds Vite assets.
- Generates APP_KEY.
- Runs initial Laravel migrations against PostgreSQL.
- Sets runtime write permissions for `storage` and `bootstrap/cache`.
- Checks the local HTTP response.

## Notes

- `APP_URL` is temporarily `http://localhost`; change it after the school hostname is selected and Cloudflare proxy/Tunnel behavior is configured.
- No Cloudflare Tunnel, R2 bucket, R2 key, or public media route is configured by this bootstrap.
- The media pipeline and identity/authorization features are later project phases.
- Do not commit `.env`, media files, database dumps, or credentials.
- Do not merge the feature branch into `main` until the application and tests have been reviewed.
