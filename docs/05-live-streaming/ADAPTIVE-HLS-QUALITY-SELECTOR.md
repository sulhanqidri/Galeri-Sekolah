# Adaptive HLS quality selector (clone rollout)

## Design

The public viewer prefers `/__stream/abr/master.m3u8`. If the adaptive playlist is not
available, it falls back to the existing MediaMTX playlist:

`/__stream/hls/live/index.m3u8`

The viewer only exposes qualities present in the master playlist. It does not invent
1080p/720p choices when the source is lower resolution or the ABR process is unavailable.
Hls.js users can select a rendition or Auto. Safari/native-HLS browsers use the variant
playlist URLs parsed from the master playlist.

The ABR process is on-demand with the live path:
- MediaMTX `runOnAvailable` starts FFmpeg when the `live` path becomes available.
- MediaMTX `runOnUnavailable` stops FFmpeg when the path becomes unavailable.
- The top rendition is copied when the incoming stream is H.264.
- Up to two lower renditions are encoded with one x264 thread each.
- HLS playlists and segments live under `/run/mediamtx-abr` (RAM-backed runtime storage).
- No recording file is created. MediaMTX's existing `record: false` remains unchanged.

## Important capacity warning

The clone VM has 2 vCPU and 3.8 GiB RAM. Two concurrent x264 encoders can still use
substantial CPU, especially if the incoming codec is not H.264 or the source is 1080p.
The top H.264 rendition is copied to avoid one full-resolution encode, but the lower
renditions still require encoding.

Install and validate FFmpeg first. Do not enable the hooks until a manual test shows:
1. the RTSP input is readable,
2. the master playlist and all listed variants are generated,
3. CPU stays within the agreed operating headroom,
4. playback works from a second device,
5. the stop hook removes the process and temporary segments.

Start with one viewer. Then test two or more viewers while measuring MediaMTX, FFmpeg,
total CPU/RAM, and network traffic. Viewer count increases egress bandwidth even when
the transcoding workload stays constant.

## Runtime package installation (clone VM only)

```bash
sudo apt-get update
sudo apt-get install --no-install-recommends ffmpeg
/usr/bin/ffmpeg -hide_banner -version | head -n 3
/usr/bin/ffprobe -hide_banner -version | head -n 1
/usr/bin/ffmpeg -hide_banner -encoders | grep libx264
```

If `libx264` is not listed, stop and do not enable the ABR hooks.

## Install hook scripts (clone VM only)

From the repository root:

```bash
sudo install -o root -g root -m 0755 \
  deploy/mediamtx/live-abr-start.sh \
  /usr/local/sbin/galeri-live-abr-start

sudo install -o root -g root -m 0755 \
  deploy/mediamtx/live-abr-stop.sh \
  /usr/local/sbin/galeri-live-abr-stop
```

The MediaMTX service runs as `mediamtx`; the scripts write only to
`/run/mediamtx-abr` and `/var/lib/mediamtx/live-abr.log`.

## Allow the runtime directory in systemd

First back up the existing unit and drop-in. Do not replace the base service or remove
its existing hardening settings. Add a drop-in:

```bash
sudo mkdir -p /etc/systemd/system/mediamtx.service.d
sudo cp -a /etc/systemd/system/mediamtx.service.d/override.conf \
  /etc/systemd/system/mediamtx.service.d/override.conf.backup-abr
sudo systemctl cat mediamtx
```

Create `/etc/systemd/system/mediamtx.service.d/abr.conf` with:

```ini
[Service]
RuntimeDirectory=mediamtx-abr
RuntimeDirectoryMode=0755
RuntimeDirectoryPreserve=restart
ReadWritePaths=/run/mediamtx-abr
```

This adds the private runtime directory to the hardened service's writable paths. The
systemd service user owns the runtime directory. Do not broaden filesystem permissions.

## MediaMTX path hooks

Back up `/etc/mediamtx/mediamtx.yml`. Under the existing `paths:` → `live:` block,
keep all existing settings (especially `record: false`) and add:

```yaml
    runOnAvailable: /usr/local/sbin/galeri-live-abr-start
    runOnAvailableRestart: no
    runOnUnavailable: /usr/local/sbin/galeri-live-abr-stop
```

Do not create a second `live:` entry. The hook uses the RTSP port exported by MediaMTX
and reads the local `live` path. The default RTSP port is 8554; if the existing
configuration changes it, the hook receives the actual `RTSP_PORT`.

## Nginx static HLS alias

Back up the active Laravel site before editing it. Add this location before any more
generic `/__stream/` proxy location, without removing the existing HLS or WebRTC routes:

```nginx
location ^~ /__stream/abr/ {
    alias /run/mediamtx-abr/;
    autoindex off;

    types {
        application/vnd.apple.mpegurl m3u8;
        video/mp2t ts;
    }
    default_type application/octet-stream;

    add_header Cache-Control "no-store" always;
    add_header X-Content-Type-Options "nosniff" always;
}
```

This serves the generated master playlist, variant playlists, and short-lived segments
from the RAM-backed directory. The URL remains same-origin with the Laravel page.

## Validate before enabling

1. Confirm the hook scripts are executable and the service account can read them.
2. Run `sudo nginx -t` before reloading Nginx.
3. Validate the MediaMTX YAML with its own configuration check / controlled service
   restart after a backup.
4. Start a test live stream and inspect:
   `/var/lib/mediamtx/live-abr.log`,
   `/run/mediamtx-abr/master.m3u8`,
   `/run/mediamtx-abr/variant_*.m3u8`.
5. Open `/live` from a separate browser/device and confirm the selector lists only the
   generated renditions.
6. Stop the stream. Confirm the FFmpeg PID is gone and the temporary directory is empty.
7. Repeat with a source below 480p; the selector must not claim it is 720p or 1080p.

Do not make these changes on production without explicit approval and a separate capacity
review.
