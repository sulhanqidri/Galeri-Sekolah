# User Profile Data Model — Phase 2 Design

**Status:** Proposed design; review before implementation
**Branch:** `feature/phase-2-identity-catalog`
**Scope:** User Profiles and Role Model

## 1. Design objectives

The profile model must:

- Keep authentication identity separate from school identity verification.
- Minimize collection of personal data, especially student data.
- Avoid duplicating fields already stored in the users table.
- Support multiple explicitly assigned global roles.
- Allow future teacher/student verification without redesigning authentication.
- Keep authorization deny-by-default.

## 2. Canonical authentication identity

The existing `users` table remains the canonical identity record.

| Column | Purpose | Rule |
|---|---|---|
| `id` | Internal primary key | Database-generated |
| `username` | Login identifier | Unique; chosen during activation; not public display data |
| `name` | Account name | Required |
| `email` | Optional contact address | Optional; unique when present |
| `email_verified_at` | Email ownership verification | Nullable; not school verification |
| `password` | Authentication secret | Store password hash only |
| `remember_token` | Session remember-me support | Nullable |
| `created_at` / `updated_at` | Record timestamps | Laravel-managed |

The current login flow uses email and password. Public registration is disabled.

The login identifier decision is governed by ADR-0005: school accounts use a unique username chosen by the user during controlled activation. Email is optional contact data and is not used for login. This profile design must not independently redefine the authentication identifier.

## 3. No separate user_profiles table for the initial iteration

A separate `user_profiles` table is not justified yet.

The current common profile data consists only of `name` and `email`, which already exist in `users`. Duplicating them would introduce additional joins and synchronization risks without providing a meaningful capability.

If a concrete profile requirement appears later, add a separate table only for fields that genuinely belong outside authentication identity.

## 4. Global roles and permissions

Role and permission data is stored through Spatie Laravel Permission.

The relationship is:

- One user may have multiple explicitly assigned global roles.
- Roles contain permissions.
- User-role assignments are stored in `model_has_roles`.
- Role-permission assignments are stored in `role_has_permissions`.
- Direct user permissions are not the normal assignment mechanism.

The four global roles remain:

- `super_admin`
- `documentation_editor`
- `teacher`
- `student`

Visitor remains an unauthenticated guest, not a persisted role.

Global roles do not replace event membership or resource-level authorization. Event and album access must later be enforced using Laravel Policies.

## 5. Personal data minimization

Do not add the following fields merely to make a profile appear complete:

- Date of birth
- Home address
- Personal phone number
- Gender
- NISN
- NIP
- NUPTK
- Class or major
- Identity document images
- Profile photograph

Any future collection must have a documented purpose, authorized access policy, retention rule, and school approval where required.

## 6. Student name visibility

The account name is not automatically a public display name.

- Full student names must not be displayed by default in the public gallery.
- Authenticated administrative interfaces may show account names according to permission.
- Public media delivery must not expose contributor identity through filenames, metadata, or response payloads unless explicitly approved.
- If a public byline is later required, design a separate optional display mechanism and privacy rule.

## 7. School identity verification boundary

School identity verification is separate from email ownership.

The following facts must remain distinct:

- Authentication identity: identifies the account used to log in.
- Email verification: confirms control of an email address, when enabled.
- School identity verification: confirms that the person is an authorized teacher or student.
- Global role assignment: grants application capabilities after an authorized assignment.

Teacher/student verification belongs to the next roadmap item.

That item must determine the minimum school-issued identifier or evidence required, who may verify it, the verification lifecycle, rejection/revocation handling, and audit requirements.

Do not treat `email_verified_at` as proof of school identity.

## 8. Account lifecycle boundary

Account suspension, deactivation, and school verification status must not be inferred from global roles.

A future account lifecycle design must define how inactive or suspended accounts are denied access before privileged Gate bypasses are applied. Super Admin privileges must never reactivate or override a disabled account implicitly.

No account-status column or school-verification column is introduced by this design.

## 9. Database migration boundary

This design does not introduce:

- A `user_profiles` table.
- Teacher or student profile tables.
- A `users.role` column.
- School identity verification columns.
- Account lifecycle status columns.
- Event membership or assignment tables.

The Spatie role/permission migration is a separate implementation artifact and remains subject to review before production execution.

No production migration, production seeder, or real user provisioning is authorized by this document.

## 10. Completion criteria for this design

Before implementation is considered complete:

1. Authentication identity remains in `users`.
2. Global roles and permissions use the approved RBAC model.
3. No duplicate profile table or unnecessary personal data is introduced.
4. Student public-name privacy is preserved.
5. School verification remains distinct from email verification.
6. Event and album authorization is deferred to resource-level Policies in the relevant roadmap items.
7. All required migrations and tests are reviewed before production execution.
