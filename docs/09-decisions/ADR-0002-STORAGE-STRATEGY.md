# ADR-0002: Object Storage and Free-Tier Guardrails

- **Status:** Accepted with implementation validation pending
- **Date:** 2026-12-07

## Context

Teachers and students will contribute many images and videos. The VPS has a 50 GB virtual disk and must not become the permanent media archive. The project prioritizes free services and wants to avoid accidental charges.

## Decision

Use Cloudflare R2 Standard as the initial object storage target, with direct browser uploads authorized by Laravel using short-lived presigned URLs.

Use separate logical storage areas for:
- Quarantine/incoming objects.
- Private original masters.
- Processed derivatives eligible for publication.

The implementation may use separate buckets or tightly controlled prefixes after validating the access model.

## Free-tier policy

- Target the R2 free allowance only.
- Do not assume the free tier is unlimited.
- Maintain an application-level admission cap below the provider's free allowance; initial planning target is 8 GiB of accounted objects.
- Track original, derivative, and pending object sizes.
- Reconcile application accounting with actual object storage.
- Stop issuing new upload URLs when the project cap or provider budget guardrail is reached.
- Monitor the Cloudflare account billing/usage dashboard.
- Do not enable paid add-ons or intentionally exceed free allowances without explicit approval.

Provider pricing and free-tier terms can change. Re-check official Cloudflare pricing before production.

## Consequences

- Large files do not consume VPS upload bandwidth or temporary disk during browser upload.
- Application code must handle reservation, completion, failed upload, orphan cleanup, and quota reconciliation.
- Free-tier limits apply to storage and operations; the app must monitor both.
- R2 storage is not a substitute for an independent archive backup.
- If the school needs guaranteed long-term storage beyond the free allowance, it must choose a funded storage plan or manage its own archive capacity.

## Revisit when

The school approves a storage budget, actual volume exceeds the free guardrail, or a tested backup/access requirement needs a different design.
