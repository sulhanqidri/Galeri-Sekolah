# Teacher and Student Account Migration Plan

**Status:** Proposed; no migration has been executed
**Branch:** `feature/phase-2-identity-catalog`
**Related design:** `TEACHER-STUDENT-ACCOUNT-VERIFICATION-DESIGN.md`

## 1. Production database baseline

Read-only inventory on 2026-12-08:

| Check | Observed result |
|---|---|
| `users` rows | 0 |
| Rows with email | 0 |
| Rows without email | 0 |
| `users.email` | NOT NULL |
| Email index | Unique |
| `users.username` | Does not exist |
| Existing user accounts requiring controlled migration | None at inventory time |

The inventory is a point-in-time observation. Recheck immediately before migration. If accounts appear before migration, preserve their records and move them to `pending`; leave `username` NULL until the user chooses one during controlled activation. Do not generate or backfill usernames automatically.

The existing Spatie permission migration is a separate pending migration and must be reviewed and executed in the approved deployment sequence.

## 2. Target schema

### 2.1 Existing `users` table

Keep the current authentication table and add:

| Column | Type | Requirement |
|---|---|---|
| `username` | varchar(32) | Nullable while pending; unique and required before activation completes |
| `account_status` | varchar(20) | Required, default `pending` |
| `activated_at` | timestamp nullable | Set after successful activation |

Change `email` to nullable while retaining its unique constraint.

PostgreSQL's ordinary unique index permits multiple NULL values. Non-null email values remain unique.

Do not add `username`, `account_status`, or `activated_at` to general mass assignment. Only dedicated provisioning and activation services may change these fields.

The current `name`, `password`, and timestamps remain.

### 2.2 Username

The username is chosen by the user during one-time account activation.

Apply the following rules:

- Minimum 4 and maximum 32 characters.
- Allow lowercase ASCII letters, numbers, periods, underscores, and hyphens.
- The first and last characters must be letters or numbers.
- Normalize to lowercase before checking uniqueness and storing.
- Enforce uniqueness through a database unique index.
- Reserve sensitive/system names such as `admin`, `administrator`, `root`, `superadmin`, `support`, and route names.
- Do not encode personal, school, class, or birth-date information.
- Users cannot change their username after activation. Corrections require an authorized and audited administrator process.

The username remains NULL while the account is pending. It is required during activation and must be stored in the same transaction that completes activation.

Do not generate random or placeholder usernames for pending accounts. Existing accounts encountered during migration must remain pending and choose a username through the controlled activation process.

### 2.3 Account status

Allowed values:

- `pending`
- `active`
- `suspended`
- `disabled`

Newly provisioned accounts start as `pending`.

An account becomes `active` only after activation and required school identity verification are both complete.

An existing account encountered during migration must not be automatically activated. Existing accounts default to `pending` and require controlled review.

### 2.4 `account_activation_tokens`

Create a table with:

- `id`
- `user_id`
- `token_hash`
- `expires_at`
- `used_at` nullable
- `invalidated_at` nullable
- `issued_by_user_id` nullable
- `created_at`

Rules:

- Generate token material using a cryptographically secure random source.
- Store only a SHA-256 hash of the token.
- Token hash is unique.
- Token is single-use.
- Recommended expiry: 24 hours.
- Reissuing an activation token invalidates prior unused tokens.
- Activation sets the password and `activated_at`, but does not grant a role by itself.
- Do not log or display raw activation tokens after issuance.

### 2.5 `school_identity_verifications`

Create an append-only decision-history table:

- `id`
- `user_id`
- `identity_type` (`teacher` or `student`)
- `status` (`pending`, `verified`, `rejected`, `revoked`)
- `verification_method`
- `submitted_by_user_id`
- `reviewed_by_user_id` nullable
- `reviewed_at` nullable
- `created_at`

Rules:

- A new decision creates a new record; prior decisions are not overwritten.
- The effective identity grant is determined by the latest explicit `verified` or `revoked` decision for each `(user_id, identity_type)` pair, ordered by primary key. A `pending` or `rejected` submission does not cancel an earlier verified grant. A `revoked` decision ends that grant until a later `verified` decision is recorded.
- A pending or rejected submission does not create a grant and does not cancel a previously verified grant.
- Revocation creates a new `revoked` record.
- Reviewer cannot be the account subject.
- Verification method must be selected from an approved allowlist.
- Do not store identity-card scans, NISN, NIP, NUPTK, date of birth, home address, or unnecessary free-text notes.
- The school verifies identity against its authoritative records outside the application.

Use restrictive foreign keys for the subject account. Actor references may become NULL if an administrator account is later disabled or removed, while the historical decision remains.

### 2.6 `account_status_events`

Create a separate append-only status history:

- `id`
- `user_id`
- `old_status` nullable for initial provisioning
- `new_status`
- `reason_code`
- `actor_user_id` nullable for controlled system bootstrap
- `created_at`

Every account status transition must write an event in the same database transaction.

Do not store sensitive case details in `reason_code`. Use an allowlisted set of administrative reason codes.

## 3. Index and constraint requirements

- Unique index on `users.username`.
- Retain unique index on non-null `users.email`.
- Index `users.account_status`.
- Index activation tokens by `user_id` and `expires_at`.
- Unique index on `account_activation_tokens.token_hash`.
- Index verification history by `user_id`, `identity_type`, and descending primary key.
- Index status events by `user_id` and descending primary key.
- Validate allowed status and identity type values in application code and automated tests.
- All state changes and associated history inserts must be transactional.

Do not add PostgreSQL-specific partial indexes or triggers unless their compatibility with the project's SQLite test suite and deployment migration process has been explicitly tested.

## 4. Migration execution order

### Migration A — authentication identity and lifecycle

1. Add nullable `username`.
2. Add `account_status` with default `pending`.
3. Add nullable `activated_at`.
4. Existing accounts must remain `pending` during the migration. Do not generate random or placeholder usernames for them.
5. Verify there are no duplicate non-NULL usernames and no active account has a NULL username.
6. Add a unique index on `username`. Do not enforce global NOT NULL because pending accounts may not yet have activated.
7. Make email nullable while preserving its unique index.
8. Add the account status index.

Do not invent usernames for pending accounts. Existing accounts must be moved to pending status and choose a username through controlled activation. Recheck production inventory immediately before migration.

If rollback is requested after optional-email accounts exist, refuse to restore `email NOT NULL` until every account has a valid unique email. Never invent placeholder addresses.

### Migration B — activation tokens

Create `account_activation_tokens` with foreign keys, unique token hash, expiry, used, and invalidation fields.

### Migration C — school identity verification history

Create `school_identity_verifications` with immutable decision-history semantics, indexes, and actor references.

### Migration D — account status history

Create `account_status_events` and use it for all account lifecycle transitions.

### Migration E — RBAC catalogue update

Add `users.verify_school_identity` to the permission catalogue.

Assign it only to `super_admin` initially. Do not add it to Teacher, Student, or Documentation Editor.

Update the role-permission seeder and its idempotency tests.

## 5. Authentication implementation sequence

1. Change Fortify username attribute from `email` to `username`.
2. Change the login input field and validation to `username`.
3. Implement authentication using `username` and password only; do not retain email fallback.
4. Reject all non-active accounts with the same generic authentication failure.
5. Preserve identifier-plus-IP rate limiting.
6. Add an IP-wide login rate limit to mitigate attempts across multiple guessed identifiers.
7. Keep public registration and password recovery disabled.
8. Keep email as optional contact data, not a username.
9. Update profile display to show `username` as the account identifier.
10. Keep username, account status, email, and role read-only in the user's profile.
11. Add an authenticated-request middleware that rechecks account status on every protected request and invalidates the session for inactive accounts.
12. Update Super Admin `Gate::before` so account status is checked before the Super Admin bypass.
13. Ensure school verification is checked for teacher/student capabilities before resource-level authorization.

The existing login rate limiter must not be weakened while changing the identifier.

## 6. Provisioning and verification transaction boundaries

Account provisioning:

- An authorized administrator creates a `pending` user.
- The user chooses a username during activation; the application validates and enforces its uniqueness.
- A pending school identity verification record is created.
- An activation token is issued.
- The activation token is delivered through an approved school channel. The user chooses a username during activation.

Activation:

- Validate token hash and expiry.
- Reject used or invalidated tokens.
- Validate and store the user's chosen unique username.
- Set a new password hash.
- Set `activated_at`.
- Mark token as used.
- Do not change `account_status` to active unless the required school identity is already verified.

School identity approval:

- Require `users.verify_school_identity`.
- Require reviewer to be distinct from the account subject.
- Create a new verification decision record.
- Assign the corresponding global role only after verification succeeds.
- Change account status to active only when activation and verification conditions are satisfied.
- Record account status event in the same transaction.

Revocation or suspension:

- Create a new verification decision when identity is revoked.
- Remove or invalidate the corresponding teacher/student capability.
- Set account status according to the authorized decision.
- Record the status transition in `account_status_events`.
- Invalidate active sessions on the next protected request.

## 7. First Super Admin provisioning

Do not create a Super Admin through a public route or normal account activation.

A separate, reviewed, one-time CLI provisioning procedure must:

- Require explicit operator access to the server.
- Do not generate usernames automatically. Users choose their username during controlled activation.
- Set an active account and activation timestamp through a controlled process.
- Assign `super_admin`.
- Record the bootstrap actor as a system-controlled event.
- Never print password or activation secrets into shell history or application logs.
- Refuse to run if a Super Admin already exists unless an explicit recovery procedure is used.

No Super Admin is created by these migrations or seeders.

## 8. Required automated tests

### Migration and schema

- Migrations succeed on a disposable PostgreSQL database.
- Migrations succeed in the configured SQLite test suite or database-specific behavior is explicitly isolated.
- Existing users remain pending with NULL usernames until they choose a username during controlled activation. No random username backfill is performed.
- Existing accounts remain pending after migration.
- Multiple users may have NULL email values.
- Non-null email remains unique.
- Login identifier is non-null and unique.
- Rollback refuses unsafe restoration of non-null email.

### Authentication and lifecycle

- Login with valid username and password succeeds.
- Login by email is not accepted.
- Pending, suspended, and disabled accounts cannot log in.
- Inactive Super Admin cannot log in or bypass Gate.
- Inactive sessions are denied on subsequent requests.
- IP and identifier rate limits are enforced.
- Unknown and inactive accounts produce non-enumerating responses.

### Activation and verification

- Token is hashed at rest.
- Token expires and cannot be reused.
- Reissued token invalidates prior token.
- Activation alone does not grant a role or activate the account without verification.
- Teacher role requires current verified teacher identity.
- Student role requires current verified student identity.
- A rejected submission with no earlier verified grant does not authorize the corresponding capability.
- A later rejected submission does not cancel an earlier verified grant.
- A revoked decision removes the corresponding currently active identity grant.
- Reviewer cannot approve their own identity.
- Every decision retains reviewer and timestamp history.
- Users cannot change their own username, email, account status, or role.

## 9. Production rollout checklist

Before production migration:

1. Confirm the intended branch and clean worktree.
2. Review the complete migration diff.
3. Take and verify a PostgreSQL backup.
4. Re-run the read-only account inventory immediately before deployment.
5. Confirm there are no unexpected users or pending registrations.
6. Test all migrations on a disposable PostgreSQL database matching production version.
7. Run the full application test suite.
8. Put the application into controlled maintenance mode if required by the deployment plan.
9. Execute migrations only after explicit authorization.
10. Verify schema, indexes, constraints, and migration history.
11. Seed only roles and permissions; do not create users.
12. Provision the first Super Admin through its separately reviewed procedure.
13. Verify login, inactive-account denial, and audit events.
14. Keep the origin private; this procedure does not authorize public exposure.

## 10. Current completion boundary

The production inventory observed zero users at the time of inspection. Recheck before deployment; any accounts found must remain pending and choose a username during controlled activation. No automatic username backfill is permitted.

This plan is not an executed migration. It does not authorize:

- Production database changes.
- Production role seeding.
- Real account provisioning.
- Super Admin creation.
- Public registration or password recovery.
- Merge to `main`.
- Public exposure of the application.

Implementation must be reviewed and tested before production execution.

## 11. Review clarification — effective identity and role history

### 11.1 Effective identity grant

The effective identity grant is determined by the latest explicit `verified` or `revoked` decision for each `(user_id, identity_type)` pair, ordered by primary key.

- `pending` and `rejected` submissions do not revoke an existing verified grant.
- `verified` grants the identity capability.
- `revoked` ends the grant.
- A subsequent `verified` decision may reinstate the identity.
- Teacher verification controls only the Teacher role.
- Student verification controls only the Student role.

A pending re-verification must not silently revoke an already approved user.

### 11.2 User role assignment event history

Add a `user_role_assignment_events` table.

Fields:

- `id`
- `user_id`
- `role_id`
- `event_type` (`granted` or `revoked`)
- `actor_user_id` nullable only for controlled system provisioning
- `reason_code`
- `created_at`

Requirements:

- Append-only; application code must not update or delete historical events.
- `user_id` and `role_id` references must prevent deletion from erasing history.
- `actor_user_id` may become NULL if the actor account is later deleted.
- Add indexes by `user_id` and event ID, and by `role_id`.
- Store reason codes from an allowlist; do not store sensitive personal notes.
- Each event must be inserted in the same database transaction as the matching Spatie `assignRole` or `removeRole` operation.
- Record an event only when the role assignment actually changes; repeated idempotent assignment must not create duplicate grant events.
- Initial Super Admin provisioning must also create a `granted` event.
- Role-permission catalogue seeding does not create user-role assignment events.

This table records role history. It does not replace the later general Audit Log foundation.

### 11.3 Identity and role transitions

- Revoking Teacher identity removes the Teacher role but preserves independently valid Student, Editor, or Super Admin assignments.
- Revoking Student identity removes the Student role but preserves independently valid Teacher, Editor, or Super Admin assignments.
- A user holding both Teacher and Student roles must have two independently verified identities.
- A pending or rejected verification for one identity type must not revoke the other identity type.
- If no independently authorized role remains after revocation, suspend the account and record the status transition.
- Super Admin and Documentation Editor access still requires `account_status = active`.

### 11.4 Migration order addition

Add a migration after the RBAC permission catalogue update to create `user_role_assignment_events`. Do not assign real user roles during migrations.

### 11.5 Additional required tests

- Pending re-verification does not cancel an existing verified identity.
- Rejected re-verification does not cancel an existing verified identity.
- Revoking Teacher identity removes Teacher but preserves an independently valid Student or Editor role.
- Revoking Student identity removes Student but preserves an independently valid Teacher or Editor role.
- A role grant writes exactly one corresponding role event.
- A role revocation writes exactly one corresponding role event.
- Repeated idempotent role assignment does not create duplicate events.
- Role pivot changes and event inserts roll back together on failure.
- Role event history cannot be edited or deleted through application endpoints.
- When no independently authorized role remains after revocation, account suspension and its status event are recorded.
