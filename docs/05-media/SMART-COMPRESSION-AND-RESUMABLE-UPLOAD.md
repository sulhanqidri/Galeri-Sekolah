# Smart media compression and resumable uploads

## Scope

This feature keeps the existing private-original, derived-media, moderation, publication,
and storage-quota workflow. It does not create a second media library.

- Browser uploads files in 4 MiB chunks.
- Chunk acknowledgements are stored in PostgreSQL; chunks remain in private local storage.
- A browser can reselect the same file after a connection loss and resume missing chunks.
- Each upload session is scoped to its uploader, event, album, and quota reservation.
- The server assembles and validates the original file, then delegates to the existing
  MediaUploadService. The existing queue job processes derivatives in the background.
- Temporary sessions expire after 24 hours. The scheduled cleanup removes abandoned
  chunks and releases their reservations. Completed session idempotency records are
  retained for up to seven days.

## Runtime dependencies

Install on the clone VM first, then verify versions and capabilities:

```bash
sudo apt-get update
sudo apt-get install --no-install-recommends ffmpeg libvips-tools
ffmpeg -hide_banner -version | head -n 3
ffprobe -hide_banner -version | head -n 1
vips --version
vips -l | grep -i webpsave
```

The current image processor uses WebP. It does not upscale small source images.
Video output is H.264/AAC MP4, constrained to at most 1920 pixels on its long edge.

## Queue worker

The media queue is deliberately processed by one worker so video encoding does not
spawn a large number of simultaneous jobs on a small VM. Create this service only on
the clone after confirming the repository path and PHP binary:

```ini
[Unit]
Description=Galeri Sekolah media processing queue
After=network.target postgresql.service

[Service]
Type=simple
User=www-data
Group=www-data
WorkingDirectory=/var/www/galeri-sekolah
ExecStart=/usr/bin/php artisan queue:work media --queue=media --sleep=3 --tries=2 --timeout=540 --max-time=3600
Restart=always
RestartSec=5
KillSignal=SIGTERM
TimeoutStopSec=600
Nice=10
IOSchedulingClass=best-effort
IOSchedulingPriority=7

[Install]
WantedBy=multi-user.target
```

Save as `/etc/systemd/system/galeri-media-worker.service`, then:

```bash
sudo systemctl daemon-reload
sudo systemctl enable --now galeri-media-worker
sudo systemctl status galeri-media-worker --no-pager
```

The service is intentionally separate from the web/PHP-FPM and MediaMTX services.
Monitor CPU/RAM during a real upload; one worker is the initial safe concurrency.

## Scheduler

The cleanup command is scheduled hourly. Enable Laravel's scheduler on the clone with
the system cron entry below if the VM does not already run Laravel's scheduler:

```cron
* * * * * cd /var/www/galeri-sekolah && /usr/bin/php artisan schedule:run >> /dev/null 2>&1
```

## Original and derivative retention

The current quota and deletion workflow retain both the original upload and its
optimized derivatives. This is intentional for recovery/reprocessing and quality
assurance, but it consumes more disk than storing only the delivery copy. Do not
delete originals automatically until a separate retention period, backup policy,
and reprocessing policy have been approved.

## Operations

After pulling the feature branch on the clone:

```bash
php artisan migrate --force
php artisan optimize:clear
npm ci
npm run build
php artisan route:list --path=media/uploads
php artisan media:uploads:cleanup --limit=100
```

Run media tests and verify image/video uploads before enabling this on production.
