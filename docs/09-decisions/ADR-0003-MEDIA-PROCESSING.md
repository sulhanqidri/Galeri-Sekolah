# ADR-0003: Local Media Processing with libvips and FFmpeg

- **Status:** Accepted with implementation validation pending
- **Date:** 2026-12-07

## Context

Photos and videos should be optimized automatically, but the project avoids paid media transformation/streaming services. The Debian server target has 8 vCPU, 16 GB RAM, and 50 GB virtual disk.

## Decision

Use:
- libvips for image validation/processing and WebP derivatives.
- FFmpeg for video validation, MP4 H.264/AAC derivatives, and poster frames.
- Laravel Queue for job orchestration and status tracking.

Keep original masters private in R2. Temporary local downloads and processing files must be bounded and removed only after successful output upload and integrity verification.

## Initial resource policy

- Start with one concurrent video transcode.
- Set per-file size, duration, pixel/dimension, and processing-time limits.
- Check free temporary disk before a job starts.
- Use a bounded temporary work directory.
- Apply queue timeouts, retries, and failure reporting.
- Measure CPU, RAM, disk I/O, and queue latency before increasing concurrency.

## Consequences

- No paid Cloudflare Stream or Images service is required for the initial design.
- The VPS uses CPU for encoding; direct upload still bypasses the VPS for the initial upload.
- Video jobs may take longer during peak periods, so the UI must show processing status.
- Output format compatibility and quality presets must be tested with real device samples before production.

## Revisit when

The measured local processing load becomes unacceptable or school requirements justify a separately approved managed media service.
