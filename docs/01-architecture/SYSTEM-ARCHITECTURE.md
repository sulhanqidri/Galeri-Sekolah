# System Architecture — Galeri Sekolah

## 1. Deployment target

| Komponen | Target awal |
|---|---|
| OS | Debian 13 |
| CPU | 8 vCPU |
| RAM | 16 GB |
| Virtual disk | 50 GB |
| Web server | Nginx |
| Application | Laravel / PHP |
| Database | PostgreSQL |
| Ingress | Cloudflare Tunnel |
| Media object storage | Cloudflare R2 Standard |
| Image processor | libvips |
| Video processor | FFmpeg |
| Queue | Laravel Queue; driver final ditentukan saat deployment |

Angka di atas adalah target server yang disiapkan, bukan hasil pemeriksaan server. Instalasi dan versi paket harus diverifikasi sebelum deployment.

## 2. Logical architecture

```text
                    Users (teacher / student / editor)
                                  |
                               HTTPS
                                  |
                         Cloudflare Tunnel
                                  |
                         Nginx / Laravel
                                  |
              +-------------------+-------------------+
              |                   |                   |
          PostgreSQL         Queue Manager      Upload URL API
              |                   |                   |
       metadata, users,      media jobs        short-lived URL
       events, albums,            |                   |
       permissions                |                   v
                                  |              Browser uploads
                                  |                   |
                                  v                   v
                           Media Workers        Cloudflare R2
                           libvips / FFmpeg      quarantine objects
                                  |                   |
                                  +------ read/write -+
                                  |
                         processed derivatives
                                  |
                        moderation / approval
                                  |
                      authorized media delivery
```

## 3. Responsibilities

### Laravel application

- Authentication and session management.
- Role and permission enforcement.
- Event and album management.
- Upload authorization and quota reservation.
- Short-lived presigned upload URL generation.
- Upload completion verification.
- Media state transitions.
- Moderation and publication.
- Audit logging and storage reporting.

PHP request handlers must not receive and stream large media files unless a narrowly defined exception is approved.

### PostgreSQL

Stores structured metadata only: users, roles, events, albums, media records, upload reservations, processing jobs, permissions, quotas, and audit logs. Binary media must not be stored in database columns.

### Cloudflare R2

Stores object files. Use separate buckets or strictly separated prefixes for:
- Incoming/quarantine uploads.
- Private originals/masters.
- Approved derivatives for gallery delivery.

The exact bucket and domain arrangement must be validated during implementation. Never expose an R2 secret key to the browser.

### Media workers

- libvips: image orientation handling, metadata stripping, resizing, and WebP derivatives.
- FFmpeg: video validation, transcoding, thumbnail generation, and output verification.
- Queue workers: retries, status updates, failure handling, and cleanup.

Initially limit video transcoding concurrency to one job. Increase only after measuring CPU, RAM, disk I/O, and queue latency.

## 4. Upload lifecycle

1. User authenticates and selects an event and album.
2. Laravel verifies event access, account status, role, file count, allowed media type, declared size, and remaining quota.
3. Laravel reserves quota and creates a pending media record.
4. Laravel issues a short-lived, object-specific presigned upload URL.
5. Browser uploads directly to the quarantine area in R2.
6. Browser reports completion to Laravel.
7. Laravel verifies object existence and actual size using storage metadata; client-reported values are not trusted.
8. A background job validates file signature, MIME type, size, and media readability.
9. Worker processes a derivative. Master remains private.
10. Editor reviews the contribution.
11. Approved derivative is made available through the correct public/internal delivery policy.
12. Failed, expired, or abandoned uploads release reservations and are cleaned up safely.

## 5. Media processing policy

### Images

- Preserve original master privately.
- Normalize orientation.
- Strip EXIF metadata, especially GPS coordinates, from public derivatives.
- Generate thumbnail and gallery-size WebP derivatives.
- Enforce pixel/dimension limits to reduce decompression-bomb risk.
- Do not overwrite the original.

### Videos

- Preserve original master privately.
- Validate container and streams before processing.
- Generate MP4 H.264/AAC derivative where compatible with the source.
- Generate poster/thumbnail.
- Use bounded CPU, RAM, and temporary disk.
- Start with one concurrent video conversion job.
- Delete temporary local copies only after output upload and integrity checks succeed.

## 6. Storage and cost guardrails

- Target R2 free tier; no promise that usage will always remain free.
- Set an application hard admission limit below the provider's free allowance (initial planning target: 8 GiB of accounted objects).
- Reserve capacity before issuing an upload URL.
- Reconcile database usage with object storage on a schedule.
- Include pending uploads and derivative copies in capacity accounting.
- Deny new uploads when the internal limit is reached.
- Alert before approaching the limit.
- Do not silently upgrade to a paid plan or enable paid add-ons.
- Check current Cloudflare prices and free-tier terms before enabling production billing.

The application limit is a guardrail, not a substitute for checking the provider billing dashboard and account-level settings.

## 7. VPS disk policy

The 50 GB virtual disk is for OS, application, database, logs, cache, and bounded temporary processing. It is not the permanent media archive.

- Set a processing temporary directory and maximum job size.
- Check free disk space before processing.
- Rotate logs.
- Configure queue retry and timeout values.
- Keep database backups off-host.
- Clean temporary files only after successful verification.

## 8. Media access and delivery

- All new media is private by default.
- Public derivatives may be served from an explicitly configured public media hostname after approval.
- Internal/private media must be delivered using authorization checks and short-lived access URLs or an equivalent protected delivery design.
- Original masters are never publicly exposed.
- Do not treat an unguessable object key as authorization.

## 9. Operational observability

Monitor:
- VPS disk, RAM, CPU, load, and service health.
- Queue depth, processing age, and failed jobs.
- R2 object count and bytes by bucket/prefix.
- Pending upload reservations and expired uploads.
- Storage quota and estimated provider usage.
- Media processing failure rates.
- Database backup success.

## 10. Open implementation decisions

The following must be finalized before production:
- Exact Laravel and PHP versions compatible with Debian 13.
- Queue backend and worker supervisor.
- Public media domain and private delivery mechanism.
- Whether originals are also backed up to an independent local/external archive.
- School identity verification and account provisioning workflow.
- Final consent/retention policy.
