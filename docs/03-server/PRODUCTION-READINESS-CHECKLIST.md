# Production Readiness Checklist

Do not mark the application production-ready until all applicable checks have evidence.

## Host and OS

- [ ] Debian 13 release verified.
- [ ] OS packages updated.
- [ ] Non-root sudo administrator available.
- [ ] SSH access tested and recovery console available.
- [ ] Time zone set to Asia/Jakarta.
- [ ] CPU/RAM/disk match the approved target.
- [ ] Disk alert and log rotation configured.
- [ ] Reboot test completed.

## Network and Tunnel

- [ ] Named Cloudflare Tunnel created.
- [ ] Tunnel token stored outside repository.
- [ ] Nginx origin bound to loopback or approved private interface.
- [ ] Public hostname routes through Tunnel.
- [ ] No unintended public origin ports.
- [ ] PostgreSQL and queue/cache services are not internet-exposed.
- [ ] SSH restricted to management access.

## Application

- [ ] Laravel supported version installed.
- [ ] APP_KEY generated securely on server.
- [ ] `.env` is outside Git and has restrictive permissions.
- [ ] Nginx root points only to Laravel `public/`.
- [ ] Debug disabled in production.
- [ ] Trusted proxy / HTTPS behavior reviewed.
- [ ] Authentication and authorization tests pass.
- [ ] Rate limiting and CSRF protections verified.

## Database and jobs

- [ ] Dedicated PostgreSQL role and database.
- [ ] No application superuser credentials.
- [ ] PostgreSQL binds only to approved interfaces.
- [ ] Queue worker is supervised.
- [ ] Retry, timeout, and failed-job handling tested.
- [ ] Queue concurrency is bounded.

## Object storage

- [ ] R2 bucket access is private by default.
- [ ] Credentials are least-privilege and server-only.
- [ ] Presigned URL expiry and object path restrictions tested.
- [ ] CORS uses exact approved origins.
- [ ] Upload quotas and reservations enforced server-side.
- [ ] Orphan and incomplete upload cleanup tested.
- [ ] Usage reconciliation and budget alerts configured.
- [ ] No paid feature enabled without written approval.

## Media processing

- [ ] Image processing strips public EXIF/GPS metadata.
- [ ] Image dimensions and pixel limits enforced.
- [ ] Video container/codec validation implemented.
- [ ] FFmpeg process uses safe argument arrays, not shell-interpolated user input.
- [ ] CPU, memory, duration, and temporary-disk limits configured.
- [ ] Failed job and retry behavior tested.
- [ ] Originals retained until backup/output verification succeeds.

## Privacy and backup

- [ ] School approval and consent/permission process documented.
- [ ] Public/internal visibility defaults tested.
- [ ] Unapproved media is inaccessible publicly.
- [ ] Takedown and privacy complaint process tested.
- [ ] Database backup stored off-host.
- [ ] Original media backup strategy documented.
- [ ] Restore drill completed.
- [ ] Audit logs available to authorized administrators only.
