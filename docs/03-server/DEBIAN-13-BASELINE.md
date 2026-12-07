# Debian 13 Server Baseline

## Target

| Item | Target |
|---|---|
| Hostname | `galeri-smkn1` (suggested; confirm during installation) |
| OS | Debian GNU/Linux 13 (trixie) |
| CPU | 8 vCPU |
| RAM | 16 GB |
| Virtual disk | 50 GB |
| Time zone | `Asia/Jakarta` |
| Filesystem | ext4 is acceptable |
| Network exposure | Cloudflare Tunnel for web ingress |

This document describes the intended baseline. It does not assert that the server has been installed or inspected.

## Installer choices

- Install Debian 13 minimal system.
- Do not install a desktop environment.
- Install OpenSSH server.
- Install standard system utilities.
- Use a non-root administrator account with sudo.
- Use a strong unique password or SSH key.
- Do not reuse credentials from SQLRadius, SINAU, or other systems.
- Keep a recovery path through the hypervisor/console before changing SSH configuration.

## Disk policy

The 50 GB virtual disk is reserved for:
- Debian operating system and packages.
- Laravel application and deployment releases.
- PostgreSQL data.
- Application logs and bounded cache.
- Bounded temporary media-processing files.

It is not the long-term media archive. Media objects belong in R2 and/or an independently maintained archive.

Do not create many small partitions. A simple ext4 layout is acceptable for the initial single-purpose VM, provided the virtualization/storage platform has a recovery plan.

## First login: read-only inspection

After the installation is complete, log in using the non-root administrator account and run the script:

```bash
bash scripts/server-preflight.sh
```

The script is intended to inspect OS, CPU, RAM, disk, swap, network listeners, and installed tools. It does not install packages or change configuration.

## Before package installation

Confirm:
- Debian release is 13 (trixie).
- CPU and memory are visible as expected.
- The filesystem has adequate free space.
- System clock and time zone are correct.
- DNS resolution and outbound HTTPS work.
- SSH access works from the administrator's normal workstation.
- The administrator can use sudo.
- No other workload is sharing this VM.

Do not continue if the OS, disk layout, network, or access state differs materially from the expected baseline. Record the discrepancy first.

## Initial update policy

After preflight has been reviewed, update package indexes and installed packages using Debian's supported repositories:

```bash
sudo apt update
sudo apt full-upgrade
sudo reboot
```

Re-run the preflight after reboot. Do not add third-party PHP repositories by default. Debian 13 provides PHP 8.4, which meets the current Laravel 13 PHP requirement.

## Firewall and ingress

- Do not expose PostgreSQL to the internet.
- Do not expose Redis/queue backends to the internet.
- Nginx should listen only on loopback for the Cloudflare Tunnel origin (for example, `127.0.0.1:8080`) unless a reviewed alternative is required.
- Do not open inbound 80/443 solely for the web application when using Cloudflare Tunnel.
- Keep SSH restricted to the management network or a secure access method.
- Cloudflare Tunnel needs outbound connectivity to Cloudflare; verify firewall egress requirements before deployment.

## Credentials

Never place any of the following in this public repository:
- SSH private keys.
- Cloudflare Tunnel token or credentials JSON.
- R2 access key or secret key.
- PostgreSQL passwords.
- Laravel `APP_KEY`.
- `.env` files.
- Presigned upload/download URLs.

Use server-side secret files with restrictive permissions or a suitable secret manager. Avoid pasting secrets into chat or command histories.
