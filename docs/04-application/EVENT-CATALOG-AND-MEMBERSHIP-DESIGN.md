# Event Catalogue and Membership Design

**Branch:** `feature/phase-2-identity-catalog`  
**Status:** Implementation drafted; automated and production verification pending.

## Feature flag and rollout

The catalogue is disabled by default with `EVENT_CATALOG_ENABLED=false`. Routes and navigation remain hidden until the database migrations are applied and verified. Automated tests enable the flag through `phpunit.xml`.

Production activation sequence:
1. Pull code while the flag remains false.
2. Run tests against `galeri_sekolah_test`.
3. Back up production PostgreSQL.
4. Apply the three event migrations using the owner migration runner.
5. Verify table constraints, grants, and append-only triggers.
6. Set `EVENT_CATALOG_ENABLED=true`, rebuild Laravel config cache, then verify the event routes and pages.

Disabling the flag hides routes and navigation without deleting event records.

## Scope

This increment implements the Phase 2 roadmap item **Events and event membership/assignment**. It does not implement albums, media uploads, object storage, moderation, or public media delivery.

## Event record

The `events` table stores the event catalogue:

- `public_id`: immutable ULID used for URL binding; numeric `id` remains an internal primary key.
- `title` and optional `description`.
- Optional `starts_at` and `ends_at`, with a database check preventing an end before the start.
- `status`: `draft`, `open`, `closed`, or `archived`.
- `visibility`: `internal` or `public` for event information only.
- `created_by_user_id`: account that created the event.

Public event visibility is stored as metadata in this increment; there is not yet an unauthenticated public event page. Event pages still require login and active membership. This flag does not expose media. Public event pages and approved media delivery belong to later gallery/moderation phases.

## Membership and assignment

Each event membership binds one user to one event:

- `manager`: an active, verified Teacher who can manage the assigned event and assign contributors.
- `contributor`: an active, verified Teacher or Student who can view the assigned event. Upload behavior is not implemented in this increment.
- `status`: `active` or `revoked`.
- One membership row is retained for the event/user pair. Reassignment reactivates the row rather than deleting the previous record.
- Every assignment, role change, reactivation, and revocation appends an `event_membership_events` row.

An event must keep at least one active manager. Only a user with `events.create` (currently Super Admin) can create events, assign managers, change event visibility, archive an event, or revoke a manager. An assigned Teacher manager can update event details/status and assign or revoke contributors only.

Students cannot manage members or events. A global Teacher or Student role does not grant access to every event; an active membership is required.

## Authorization

Laravel Policy checks both:
1. Global capability (`events.create` or `events.manage.assigned`).
2. Active membership on the specific event.

Unauthorized event detail requests return 404 to avoid disclosing private event existence. Other prohibited mutations return 403.

## Data integrity

- Event and membership foreign keys use internal numeric IDs.
- Event URLs use ULIDs, never the numeric event primary key.
- Membership history is append-only; PostgreSQL rejects UPDATE, DELETE, and TRUNCATE.
- Runtime role grants are limited: event and membership rows can be read/inserted/updated; membership history can only be read/inserted.
- Records are restricted from deletion where deletion would break historical references.

## Deferred work

- Album catalogue and album-level contribution eligibility.
- Event invitations or pending membership states.
- General-purpose audit log beyond the event-membership history.
- Media upload authorization and upload quotas.
- Public event-information routes and approved media delivery.
- Consent, retention, and takedown workflow.
