# Server Preflight Result — 2026-12-07

## Status

Debian installation and initial preflight completed successfully. This report contains a sanitized summary only; private network addresses, machine identifiers, UUIDs, and host-specific secrets are intentionally omitted.

## Observed environment

| Item | Observed result |
|---|---|
| OS | Debian GNU/Linux 13 (trixie) |
| Hostname | `galeri` |
| Virtualization | VMware virtual machine |
| CPU | 8 logical CPUs exposed to guest |
| CPU model reported | Intel Core i7-8700 |
| Memory | 15 GiB visible to OS |
| Swap | 2.6 GiB |
| Virtual disk | 50 GB |
| Root filesystem | ext4, approximately 47 GB |
| Root filesystem usage at preflight | Approximately 3% |
| Available root space at preflight | Approximately 43 GB |
| Time zone | Asia/Jakarta |
| Clock synchronization | Active |
| Outbound HTTPS/DNS | Successful |
| SSH listener | TCP/22 |

The CPU topology in the guest reports 8 CPUs as 8 sockets with 1 core per socket and 1 thread per core. The guest sees 8 logical CPUs; actual hypervisor scheduling capacity must be evaluated separately if performance becomes a concern.

## Installed tools at preflight

| Tool/service | State |
|---|---|
| Git | Installed |
| cURL | Installed |
| CA certificates | Installed |
| Nginx | Not installed |
| PHP | Not installed |
| Composer | Not installed |
| PostgreSQL client/server | Not installed |
| cloudflared | Not installed |
| FFmpeg | Not installed |
| libvips tools | Not installed |

Git and cURL were installed from Debian 13 repositories. The public project repository was cloned successfully using branch `feature/phase-1-foundation`.

## Security and network notes

- Only SSH (TCP/22) was observed listening during preflight.
- No application web service was running.
- The guest uses a private RFC1918 address; this address is intentionally omitted from this public report.
- Outbound HTTPS connectivity to Debian repositories and GitHub was successful.
- Cloudflare Tunnel has not yet been configured.

## Next gate

Proceed with a reviewed installation of Nginx, PHP 8.4-FPM/CLI and required extensions, PostgreSQL, and Composer. Keep Nginx origin bound to loopback before enabling the service for Tunnel ingress. Re-run preflight and service checks after installation.

No Laravel application, production database, R2 bucket, Tunnel, or media-processing service has been deployed at the time of this report.
