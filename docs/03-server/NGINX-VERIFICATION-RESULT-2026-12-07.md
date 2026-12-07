# Nginx Loopback Installation Result — 2026-12-07

Sanitized summary of the operator-provided verification output.

## Result

**PASS**

| Check | Result |
|---|---|
| Nginx configuration test | Successful |
| Nginx service | Active |
| PHP-FPM 8.4 | Active |
| PostgreSQL | Active |
| Nginx IPv4 listener | `127.0.0.1:8080` |
| Nginx IPv6 listener | `[::1]:8080` |
| PostgreSQL IPv4 listener | `127.0.0.1:5432` |
| PostgreSQL IPv6 listener | `[::1]:5432` |
| SSH | TCP/22 |
| Public/all-interface HTTP listener | Not observed |

A separate Tailscale interface was present in the supplied listener output. It is not the Nginx web origin.

## Security result

- Nginx is bound only to IPv4/IPv6 loopback on port 8080.
- PostgreSQL remains bound only to loopback on port 5432.
- No Nginx listener on `0.0.0.0:80`, `0.0.0.0:8080`, `[::]:80`, or `[::]:8080` was observed.
- Cloudflare Tunnel is not yet configured.
- No Laravel application has been deployed yet.

## Next step

Bootstrap the Laravel 13 application in the configured web root, connect it to the dedicated PostgreSQL database, and then validate the Nginx-to-PHP-FPM request path.
