# Runtime Installation Result — 2026-12-07

This is a sanitized summary of the operator-provided installation output. No secrets or private network details are recorded.

## Verified PHP runtime

All required extensions in the installation script passed:

- ctype
- curl
- dom
- fileinfo
- filter
- hash
- mbstring
- openssl
- pcre
- pdo
- pdo_pgsql
- session
- tokenizer
- xml
- bcmath
- intl
- gd
- zip

PHP-FPM service state: active.

## Verified PostgreSQL runtime

- PostgreSQL service state: active.
- Configured listen address: `localhost`.
- Port: `5432`.
- Observed TCP listeners: IPv4 loopback `127.0.0.1:5432` and IPv6 loopback `[::1]:5432`.
- PostgreSQL is not listening on the guest's LAN interface according to the supplied output.

## Network listeners

At the time of the supplied output:
- SSH: TCP/22 on all interfaces.
- PostgreSQL: TCP/5432 on loopback only.
- Nginx: not installed and not exposed.

## Installation result

The runtime installer reported:

```text
Runtime installation completed.
Nginx has not been installed or exposed.
```

## Next step

Create a dedicated PostgreSQL login role and database for the Laravel application. The Laravel application must not connect as the PostgreSQL superuser.

Nginx should be installed/configured in a later step with a loopback-only origin for Cloudflare Tunnel ingress.
