# ADR-0001: Application Stack

- **Status:** Accepted
- **Date:** 2026-12-07
- **Decision owners:** Project owner and implementation team

## Context

The application needs authentication, role-based authorization, event/album management, direct object-storage uploads, background processing, moderation, and an administration interface. The planned server is Debian 13 with 8 vCPU, 16 GB RAM, and 50 GB virtual disk.

## Decision

Use:
- Laravel with PHP as the primary application backend.
- PostgreSQL as the relational database.
- Blade and Tailwind CSS for the initial web interface.
- Laravel Queue for asynchronous application jobs.
- Nginx as the web server.
- Cloudflare Tunnel for controlled origin connectivity.

Rust is not part of the initial backend.

## Rationale

- Laravel provides mature application primitives for authentication, authorization, validation, database migrations, filesystem abstraction, and queues.
- The primary media workloads will be handled by libvips and FFmpeg, not by PHP request handlers.
- Direct-to-R2 upload avoids routing large file bodies through Laravel.
- A second backend language would add deployment and maintenance complexity without a demonstrated bottleneck.

## Consequences

- Keep controllers thin and move media work to queued jobs.
- Measure performance before considering a rewrite or separate Rust service.
- Use supported PHP/Laravel versions verified at implementation time.
- Keep media binaries out of PostgreSQL.

## Revisit when

Measured production workloads demonstrate a specific component that cannot meet its service objective with the chosen architecture and reasonable optimization.
