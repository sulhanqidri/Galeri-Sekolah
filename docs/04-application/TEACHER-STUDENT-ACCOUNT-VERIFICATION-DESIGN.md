# Teacher and Student Account Verification — Phase 2 Design

**Status:** Proposed design; review before implementation
**Branch:** `feature/phase-2-identity-catalog`
**Roadmap item:** Teacher/student account verification

## 1. Objectives

Define a controlled account provisioning and school identity verification process for teachers and students.

The design must:

- Avoid requiring every student to own a personal email address.
- Avoid using national identity numbers as usernames.
- Keep authentication, account lifecycle, and school identity verification separate.
- Prevent unverified users from receiving teacher/student capabilities.
- Preserve a verifiable record of who approved or revoked school identity.
- Minimize collection and retention of student personal data.

## 2. Recommended username

Use a school-account username stored in `users.username`.

The user chooses the username during one-time account activation. This is not public self-registration.

Username rules:

- Minimum 4 and maximum 32 characters.
- Allow lowercase ASCII letters, numbers, periods, underscores, and hyphens.
- The first and last characters must be letters or numbers.
- Normalize to lowercase before checking uniqueness and storing.
- Enforce uniqueness in the database.
- Reserve sensitive/system names such as `admin`, `administrator`, `root`, `superadmin`, `support`, and route names.
- Users may not change their username after activation. A correction or recovery must use an authorized, audited administrator process.

The username must not be derived from or require NISN, NIP, NUPTK, date of birth, phone number, class, or other sensitive personal attributes.

`users.name` remains the account's display name. Username is an authentication identifier, not a public display name. Do not expose usernames in public gallery pages, public media metadata, or public API responses.

The activation form must explain the allowed characters and show a generic availability result without exposing other users' accounts.
## 3. Email policy

Email becomes optional and is not the username.

Proposed `users` fields:

| Field | Purpose |
|---|---|
| `username` | User-chosen unique login identifier; nullable while pending and required before activation completes |
| `name` | Account display name |
| `email` | Optional contact address, unique when present |
| `email_verified_at` | Confirms email ownership only |
| `password` | Password hash |
| `account_status` | Account lifecycle state |
| timestamps | Record creation and modification |

A missing email must not prevent a student from receiving an account.

Email must not be used for password recovery until a controlled recovery process is implemented. Email ownership verification must never count as school identity verification.

The existing unique email constraint must be changed to permit NULL values. The `username` field must have a unique constraint but remain nullable while an account is pending. A username is required before activation completes; active accounts must never have a NULL username.

## 4. Fortify authentication changes

The current Fortify configuration uses `email` as its username field.

The proposed implementation changes the username attribute to `username`.

- Login form uses `username` and password.
- Fortify username configuration uses `username`.
- Email remains a separate optional contact field.
- Existing login rate limiting must continue to use the normalized username and IP.
- Add an IP-wide rate limit to mitigate attempts spread across many guessed identifiers.
- Authentication failure messages must not reveal whether an account exists.
- Public registration remains disabled.
- Public password reset remains disabled until recovery policy is approved.

The login migration and its tests must be completed together. Do not temporarily support email and username in inconsistent ways.

## 5. Account lifecycle

Add an explicit account lifecycle state independent of school identity verification.

Proposed values:

| Status | Meaning | Authentication |
|---|---|---|
| `pending` | Provisioned but not fully activated or verified | Denied |
| `active` | Activated and eligible for use | Allowed |
| `suspended` | Temporarily blocked by an authorized administrator | Denied |
| `disabled` | Account permanently disabled | Denied |

An account must be denied before role-based authorization if its status is not `active`.

This rule must apply to Super Admin as well. `Gate::before` must check account status before granting the Super Admin bypass. Fortify authentication must also reject inactive accounts.

For teacher/student accounts, `active` requires:
- Successful account activation.
- A current verified school identity record matching the assigned teacher/student role.

A Super Admin account is provisioned separately and does not require a teacher/student identity record.

## 6. School identity verification record

Use a separate `school_identity_verifications` table.

Recommended fields:

| Field | Purpose |
|---|---|
| `id` | Primary key |
| `user_id` | Account being verified |
| `identity_type` | `teacher` or `student` |
| `status` | `pending`, `verified`, `rejected`, or `revoked` |
| `verification_method` | Approved school verification method |
| `submitted_by_user_id` | Actor who submitted or initiated the verification record |
| `reviewed_by_user_id` | Administrator who made the decision |
| `reviewed_at` | Time of the decision |
| `created_at` | Record creation time |

This table is an append-only decision history. Each new submission, approval, rejection, or revocation creates a new row. Do not overwrite prior decisions.

The effective identity grant is determined by the latest explicit `verified` or `revoked` decision for each `(user_id, identity_type)` pair, ordered by primary key. A `pending` or `rejected` submission does not cancel an earlier verified grant. A `revoked` decision ends that grant until a later `verified` decision is recorded.

A user may have both teacher and student identity types only when both are independently confirmed by the school. Multiple global roles remain subject to explicit administrative assignment.

Do not store:
- Copies of identity cards or student cards.
- NISN, NIP, or NUPTK values.
- Date of birth or home address.
- Unnecessary free-text personal notes.

The school verifies identity against its authoritative records outside the application. The application stores the decision, method, actor, and time.

## 7. Account activation

Use a separate `account_activation_tokens` table.

Recommended fields:

- `id`
- `user_id`
- `token_hash`
- `expires_at`
- `used_at`
- `issued_by_user_id`
- `created_at`

Activation rules:

- Generate at least 32 bytes of cryptographically secure random token data.
- Store only a cryptographic hash of the token.
- Make each token single-use.
- Recommended validity: 24 hours.
- Issuing a replacement invalidates prior unused tokens.
- Rate-limit activation attempts.
- Activation allows the user to set a password but does not itself approve school identity or grant a role.
- An account remains `pending` until both activation and the required school verification are complete.

The activation token is delivered through a school-approved channel. The user chooses a username during activation; the school does not need to distribute a username.

## 8. Role assignment requirements

Teacher/student role assignment must follow verified identity.

- `teacher` role requires an effective verified `teacher` identity grant as defined in Section 6.
- `student` role requires an effective verified `student` identity grant as defined in Section 6.
- A pending or rejected submission does not cancel an existing verified grant.
- A revoked decision explicitly removes the corresponding identity grant.
- Teacher and Student identities must be evaluated independently.
- `documentation_editor` may be assigned additionally to an eligible teacher through explicit administrative approval.
- Super Admin assignment remains a separate privileged provisioning procedure.
- No user may assign or elevate their own roles.

Add a dedicated permission such as `users.verify_school_identity` for the verification action. It is initially restricted to Super Admin.

Role assignment and verification decisions must be recorded for audit.

## 9. Authorization enforcement

The implementation must enforce the following order:

1. Authenticate the session.
2. Check `account_status == active`.
3. Check school identity verification for teacher/student capabilities.
4. Check global permission through Gate.
5. Check event membership or assignment through a resource Policy.
6. Check album eligibility and media state.
7. Apply visibility and publication rules.

The account status check must occur before the Super Admin `Gate::before` bypass.

Unverified accounts must not gain teacher/student access through direct permission assignment or multi-role combinations.

## 10. Provisioning workflow

Recommended school-controlled workflow:

1. An authorized administrator confirms the person's identity against official school records.
2. The administrator creates a pending account.
3. The user chooses a username during activation; the application normalizes it and validates its uniqueness.
4. The application creates a pending school identity verification record.
5. The application generates a one-time activation token.
6. The school distributes the activation token through an approved channel. The user chooses the username during activation.
7. The user activates the account and sets a password.
8. An authorized reviewer records the verification decision.
9. The application assigns the matching teacher/student role only after approval.
10. The account becomes active only after activation and verification requirements are satisfied.

No public self-registration is introduced.

## 11. Recovery, suspension, and revocation

Until a self-service recovery flow is approved:

- Lost account identifiers or passwords are handled by an authorized administrator.
- Administrators verify the requester's identity before resetting access.
- Replaced activation tokens invalidate prior tokens.
- Suspended or disabled accounts are denied login and authorization.
- Revoking school identity must prevent the associated teacher/student capability from being used.
- Preserve verification and administrative decision history; do not hard-delete accounts as a routine deactivation method.

A future self-service password recovery process may use a verified email, but it must be designed and tested separately.

## 12. Migration and implementation order

The work must be split into reviewed steps:

1. Inspect production `users` row count and account inventory without exposing personal data.
2. Add `username` and `account_status` safely.
3. Keep existing accounts pending. Do not backfill usernames automatically.
4. Make email nullable while retaining uniqueness for non-null values.
5. Enforce username uniqueness while allowing NULL for pending accounts. Require a username during activation; active accounts must never have NULL usernames.
6. Add activation token and school identity verification tables.
7. Change Fortify login configuration and login form to `username`.
8. Add account lifecycle enforcement to Fortify and Gate, including Super Admin.
9. Add controlled account provisioning, activation, verification, and role assignment.
10. Add tests for every lifecycle and authorization state.
11. Verify migrations on a disposable PostgreSQL test database before production.

Do not run production migrations or seed real accounts as part of design approval.

## 13. Required tests

At minimum:

- Login succeeds with a valid `username` and password.
- Login by email is not accepted as an alternate identifier.
- Accounts with pending, suspended, or disabled status cannot log in.
- Inactive Super Admin cannot bypass account status restrictions.
- Activation token is hashed, expires, and cannot be reused.
- Activation alone does not grant teacher/student roles.
- Teacher role requires verified teacher identity.
- Student role requires verified student identity.
- Rejected or revoked verification cannot grant the corresponding role.
- User cannot change their own `username`, email, account status, or role.
- Optional email does not prevent account creation.
- Login and activation rate limits are enforced.
- Verification decisions retain reviewer and timestamp history.

## 14. Completion boundary

This document is a design proposal for the roadmap item `Teacher/student account verification`.

It does not authorize:
- Production database migrations.
- Real teacher/student account creation.
- Production role assignment.
- Public registration.
- Public password recovery.
- Changes to the `main` branch.

The design must be reviewed before implementation. Event membership and album authorization remain separate roadmap items.

## 15. Review clarification — effective identity and role lifecycle

A pending or rejected verification submission is a request outcome, not an automatic revocation of an existing identity grant.

Effective identity rules:

- Before the first approval, no teacher/student identity capability is granted.
- `verified` grants the corresponding identity.
- A later `pending` submission does not remove a previous verified grant.
- `rejected` rejects that submission but does not by itself revoke an earlier verified grant.
- `revoked` explicitly removes the effective grant.
- A later `verified` decision may grant the identity again.

Role-specific enforcement:

- `teacher` requires an effective verified teacher identity.
- `student` requires an effective verified student identity.
- A user holding both roles must satisfy both identity checks independently.
- Revoking one identity removes only its corresponding role.
- Other independently authorized roles remain unaffected.

Account lifecycle:

- Initial activation requires successful token activation and at least one approved school identity, or a separately approved privileged provisioning flow.
- A pending additional identity does not suspend an already active account with another valid role.
- Revocation of a teacher/student identity removes only that identity's associated role.
- If no independently authorized role remains, the account is suspended through the normal account-status event workflow.
- Super Admin and Documentation Editor assignments remain separate administrative assignments and do not imply teacher/student identity.

Role assignment audit:

Every actual user-role grant or revocation must create an immutable role-assignment event in the same database transaction as the Spatie pivot change. Seeder updates to the role-permission catalogue are not user-role assignment events.
