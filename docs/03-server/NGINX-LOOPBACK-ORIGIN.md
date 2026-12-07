# Nginx Loopback Origin for Cloudflare Tunnel

## Purpose

Install Nginx but bind its origin only to loopback port 8080. Cloudflare Tunnel will later connect to `http://127.0.0.1:8080`. Do not publish TCP/8080 through a router or firewall.

## Run

```bash
cd /root/Galeri-Sekolah
bash scripts/install-nginx-loopback.sh
```

The script:
- Targets Debian 13 only.
- Prevents the package hook from starting Nginx with the default public listener.
- Installs Nginx from Debian repositories.
- Removes the default enabled site.
- Creates a site for `/var/www/galeri-sekolah/public`.
- Listens only on `127.0.0.1:8080` and `[::1]:8080`.
- Uses PHP 8.4-FPM.
- Sets a small request-body limit because media is intended to upload directly to R2.
- Tests the Nginx configuration and checks for all-interface web listeners.

## Expected state

```text
127.0.0.1:8080
[::1]:8080
```

The application directory is only a placeholder until the Laravel app is deployed. A 403/404 response is expected until the application exists.

## Security

- Never open port 8080 to the internet.
- Never configure Cloudflare Tunnel to a public/LAN interface for this single-host origin.
- PostgreSQL must remain bound to localhost.
- The web root must always be the Laravel `public` directory, never the project root.

## Repair an existing site with duplicate `try_files`

If `nginx -t` reports a duplicate `try_files` directive in `snippets/fastcgi-php.conf`, do not reinstall Nginx. The Debian PHP FastCGI snippet already includes the script existence check.

Pull the corrected branch, then run:

```bash
bash scripts/repair-nginx-loopback.sh
```

The repair script:
- Creates a timestamped backup of the current site file.
- Removes only the redundant `try_files $uri =404;` from the PHP location when the exact expected block is present.
- Runs `nginx -t`.
- Starts/enables Nginx only after the config test passes.
- Verifies the expected loopback listeners and checks for all-interface web listeners.

If the site does not match the expected block exactly, the script stops without modifying it.
