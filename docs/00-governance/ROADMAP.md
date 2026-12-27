# Implementation Roadmap

This roadmap is an ordered plan, not a claim that any phase has been completed.

## Phase 0 — Project foundation

- [x] Create public GitHub repository.
- [x] Record initial project charter.
- [x] Record system architecture baseline.
- [x] Record security and privacy baseline.
- [ ] Review and approve the blueprint.
- [ ] Confirm the school domain and account-provisioning policy.
- [ ] Confirm media consent, retention, and takedown policy.

**Exit criteria:** architecture and governance decisions are reviewed and agreed.

## Phase 1 — Server and development foundation

- [x] Complete Debian 13 installation.
- [x] Verify CPU, RAM, disk, network, time zone, and SSH access.
- [x] Install Git, cURL, and CA certificates from Debian repositories.
- [x] Clone repository and record sanitized preflight output.
- [ ] Apply OS updates and baseline hardening.
- [x] Install PHP 8.4, required extensions, Composer, and PostgreSQL from Debian repositories.
- [x] Create dedicated PostgreSQL application role and database.
- [x] Verify application credentials and database connection over localhost.
- [x] Configure and verify Nginx with loopback-only origin.
- [ ] Configure Cloudflare Tunnel.
- [x] Initialize Laravel application and environment management.
- [x] Configure queue worker and process supervision.

**Exit criteria:** a clean, monitored application environment is available without public exposure of origin services.

## Phase 2 — Identity and catalog

- [x] Authentication.
- [ ] User profiles and role model.
- [ ] Teacher/student account verification.
- [ ] Events and event membership/assignment.
- [ ] Albums and event status.
- [ ] Audit log foundation.

**Exit criteria:** users can access only events and actions authorized for them.

## Phase 3 — Storage and upload

- [ ] Create R2 bucket(s).
- [ ] Create least-privilege R2 API credentials.
- [ ] Configure Laravel S3-compatible disk.
- [ ] Configure CORS for the exact application origin.
- [ ] Implement short-lived presigned upload URLs.
- [ ] Implement quota reservation and enforcement.
- [ ] Implement completion verification and quarantine.
- [ ] Implement expired upload cleanup.

**Exit criteria:** authorized users can upload directly to R2 without routing media bytes through the VPS.

## Phase 4 — Media processing

- [ ] Install and verify libvips.
- [ ] Install and verify FFmpeg.
- [ ] Implement image derivative jobs.
- [ ] Implement video transcode and poster jobs.
- [ ] Limit concurrency and temporary disk usage.
- [ ] Implement retries, failure states, and integrity checks.
- [ ] Keep originals private.

**Exit criteria:** image/video jobs process reliably without blocking web requests or exhausting the VPS.

## Phase 5 — Moderation and galleries

- [ ] Contribution history.
- [ ] Editor review queue.
- [ ] Approve/reject workflow.
- [ ] Public and internal visibility.
- [ ] Protected media delivery.
- [ ] Responsive gallery and album pages.
- [ ] Download policy for approved media.

**Exit criteria:** unapproved or private media cannot be accessed through public routes.

## Phase 6 — Operations and production readiness

- [x] Internal storage quota dashboard and Admin capacity management.
- [x] VPS filesystem usage monitoring with warning and critical thresholds.
- [ ] Object storage usage reconciliation with the provider.
- [ ] Cloudflare usage/billing checks.
- [ ] Database backup and restore test.
- [ ] Original media archive backup test.
- [ ] Security testing and authorization tests.
- [ ] Load test for concurrent upload authorization.
- [ ] Queue and disk pressure tests.
- [ ] Production deployment checklist.

**Exit criteria:** monitoring, backups, privacy controls, and operational procedures are verified.

## Release policy

- Start with an internal pilot.
- Use synthetic/test media before real student documentation.
- Obtain school approval before public release.
- Do not enable paid Cloudflare services without explicit approval.
