# ADR-0004: Debian 13, PHP 8.4, and Laravel 13

- **Status:** Accepted, subject to package verification at installation
- **Date:** 2026-12-07

## Context

The target host is Debian 13 (trixie). The application stack selected Laravel with PHP. Runtime versions must remain supported and available from trusted package sources.

## Verified compatibility basis

As checked on 2026-12-07:
- Debian's PHP package metadata for trixie identifies PHP 8.4 as the default PHP version.
- Laravel 13 requires PHP 8.3 or newer and its current support table lists PHP 8.3–8.5.

Sources:
- Debian package metadata: https://packages.debian.org/trixie/php
- Laravel deployment requirements: https://laravel.com/php/docs/13.x/deployment
- Laravel release support policy: https://laravel.com/php/docs/13.x/releases

## Decision

Use Debian 13's PHP 8.4 packages with Laravel 13 for the initial application baseline.

Do not add a third-party PHP repository unless a concrete, documented compatibility or security requirement arises.

## Consequences

- Check package availability and security updates from Debian repositories during installation.
- Verify Composer platform requirements after generating the Laravel project.
- Pin the Laravel major version with a Composer constraint and commit `composer.lock`.
- Revisit this decision if Laravel support policy or Debian package availability changes.

## Revisit when

A framework or package upgrade requires a different supported PHP version, or Debian changes the available PHP runtime.
