# Phase 1 Application and Queue Verification — 2026-12-08

## Scope

This record captures the application and queue-worker checks performed on the Galeri Sekolah server. It is an implementation verification record, not a declaration that the whole Phase 1 or production readiness is complete.

- Repository branch: `feature/phase-1-foundation`
- Application path: `/var/www/galeri-sekolah`
- Local Nginx origin: `http://127.0.0.1:8080`

## Laravel application and environment

Verified on the server:

| Check | Result |
|---|---|
| Laravel | 13.45.0 |
| PHP CLI | 8.4.28 |
| Composer | 2.8.8 |
| APP_ENV | `production` |
| APP_DEBUG | `false` |
| APP_KEY | Present; value not recorded |
| Database connection | PostgreSQL over `127.0.0.1:5432` |
| Database / role | `galeri_sekolah` / `galeri_app` |
| Cache / session | File |
| Queue connection | Database |
| Application timezone | `Asia/Jakarta` |
| Local HTTP smoke test | HTTP 200 |
| Composer validation | Valid |
| Database migrations | Users, cache, and jobs migrations reported as applied |
| Laravel automated tests | 2 passed, 2 assertions |

The `.env` file was verified as `root:www-data` with mode `0640` and is ignored by Git. No application key or database password is recorded in this document.

The production Vite build completed and generated `public/build/manifest.json`. It emitted an optional `fontaine` optimization warning; this did not fail the build. The current `resources/js/app.js` is effectively empty, and the generated JavaScript bundle was reported as 0.00 kB. Therefore, this confirms the build pipeline, not a completed application frontend.

## Database-backed queue and process supervision

Verified configuration and runtime:

| Setting | Value |
|---|---|
| Queue driver | `database` |
| Queue table | `jobs` |
| Failed jobs table | `failed_jobs` |
| Database queue `retry_after` | 90 seconds (Laravel config default) |
| Supervisor | 4.2.5 |
| Supervisor systemd service | Enabled and active |
| Program | `galeri-queue` |
| Worker processes | 1 |
| Worker OS user/group | `www-data:www-data` |
| Queue | `default` |
| Sleep | 3 seconds |
| Tries / backoff | 3 / 3 seconds |
| Worker timeout | 60 seconds |
| Maximum worker lifetime | 3600 seconds |
| Supervisor stop wait | 75 seconds |
| Auto start / restart | Enabled |

Supervisor control socket: `/run/supervisor.sock`, owned by `root:root`, mode `0700`. The Supervisor daemon is explicitly configured to run as root so it can launch the queue child under the unprivileged `www-data` account.

Verification evidence:

1. Worker reached Supervisor `RUNNING` state under `www-data`.
2. An intentionally terminated worker process (PID 2421) was automatically replaced (PID 2473); the replacement reached `RUNNING`.
3. One temporary closure job was dispatched as `www-data`, executed successfully, and wrote a temporary marker. The worker log recorded the job as `DONE` (4.78 ms).
4. The queue returned to zero pending/reserved jobs and the failed-jobs table remained empty.
5. `php artisan queue:failed` reported no failed jobs.

The smoke test validated queue dispatch and worker execution using a temporary test job. It did not validate a domain-specific application job.

## Follow-up notes and scope boundaries

- The database queue connection currently has `after_commit=false`. Review this before application features begin dispatching jobs from within database transactions; enabling after-commit dispatch may be appropriate to prevent a worker from observing uncommitted data.
- Queue retry/timeout behavior was verified at the worker configuration level and with a successful smoke job; real business-job failure and retry scenarios remain to be tested when such jobs exist.
- Cloudflare Tunnel is not configured and remains an outstanding roadmap item.
- OS baseline hardening is not declared complete by this application report. User/account and SSH access management remain with the Owner as agreed.
- This report does not declare the application production-ready or mark the overall Phase 1 exit criteria complete.
