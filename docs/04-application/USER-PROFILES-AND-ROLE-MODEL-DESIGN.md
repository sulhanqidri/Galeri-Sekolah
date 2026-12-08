# User Profiles and Role Model — Phase 2 Design

**Status:** Proposed design; review before database migrations  
**Branch:** `feature/phase-2-identity-catalog`  
**Scope:** Phase 2 roadmap item "User profiles and role model"

## 1. Source requirements

The Project Charter identifies these actors and responsibilities:

- Visitor: views only media published for public access.
- Student: uploads media to allowed events/albums and views contribution status.
- Teacher: uploads media and manages events/albums when assigned.
- Documentation Editor: reviews, rejects, approves, and controls publication.
- Super Admin: manages accounts, roles, events, quota policy, storage, and audit.

The Security and Privacy baseline requires least privilege, deny-by-default authorization, checks for both role and event assignment/membership, and restricts media approval/publication to authorized editors/admins.

## 2. Recommended authorization architecture

Use two distinct authorization layers:

1. **Global RBAC:** roles group permissions that describe what a user may do in the application.
2. **Resource policy:** Laravel Policies validate the specific record and its context, such as event membership, contribution ownership, album availability, and media publication state.

A global role must never by itself grant access to every event, album, or media object unless that role explicitly has school-wide scope.

### Recommended implementation library

Use `spatie/laravel-permission` v8.x with Laravel's Gate and Policies. Its current v8 release line supports PHP 8.3+ and Laravel 12/13; the package's Gate integration permits standard Laravel `can()` checks. Pin a stable compatible 8.x release through Composer and review the lockfile and security audit at installation time.

Do not enable the package's `teams` feature for the current single-school deployment. Event membership is a separate resource-level relationship, not SaaS tenancy.

Use role-assigned permissions as the normal path. Do not routinely grant direct permissions to individual users. Use Laravel Policies for record-specific authorization. Handle Super Admin through a carefully scoped `Gate::before` rule returning `true` for Super Admin and `null` otherwise; do not model Super Admin as a wildcard permission.

## 3. Global roles

Stable role keys:

| Role key | Display name | Responsibility |
|---|---|---|
| `super_admin` | Super Admin | School-wide system administration |
| `documentation_editor` | Editor Dokumentasi | Editorial review and publication |
| `teacher` | Guru | Contribute media; manage only assigned events/albums |
| `student` | Siswa | Contribute media only to permitted events/albums |

**Visitor is not a persisted role.** It represents an unauthenticated guest. A guest may only access explicitly public event/album information and approved public derivatives; never private originals, internal media, or pending submissions.

Proposed role cardinality: allow multiple roles per user only when explicitly assigned by an authorized school administrator (for example, a teacher who is also a documentation editor). Role assignments are additive and must be auditable. Super Admin is a school-wide privileged role and must only be assigned through an explicit administrative process. Confirm this cardinality rule before migration.

## 4. Permission catalogue and role matrix

Permissions should express capabilities. Resource Policies provide the final scope check.

| Capability / permission key | Super Admin | Documentation Editor | Teacher | Student |
|---|:---:|:---:|:---:|:---:|
| `users.view` | Yes | No | No | No |
| `users.create` | Yes | No | No | No |
| `users.update` | Yes | No | No | No |
| `roles.assign` | Yes | No | No | No |
| `events.create` | Yes | No | No | No |
| `events.manage.assigned` | Yes | No | Assigned only | No |
| `albums.manage.assigned` | Yes | No | Assigned only | No |
| `media.upload` | Optional/admin support | No by default | Yes, policy-scoped | Yes, policy-scoped |
| `media.view.own_contributions` | Yes | Not by default | Yes | Yes |
| `media.review` | Yes | Yes | No by default | No |
| `media.approve` | Yes | Yes | No | No |
| `media.reject` | Yes | Yes | No | No |
| `media.publish` | Yes | Yes | No | No |
| `storage.quota.manage` | Yes | No | No | No |
| `storage.usage.view` | Yes | No by default | No | No |
| `audit.view` | Yes | No by default | No | No |

Notes:

- "Assigned only" means the policy must verify an active event assignment with the necessary event-level capability. A global Teacher role alone is insufficient.
- Student uploads require an active account, event membership/eligibility, an album that accepts contributions, and quota/file-policy checks.
- Editors may moderate and publish according to the school-wide editorial responsibility in the Charter. If the school later wants editor assignments limited to specific events, add explicit editorial event assignments and enforce them in Policies.
- Super Admin capability should be implemented via the Gate hook and still respect application-wide safety invariants such as disabled/suspended-account handling once that lifecycle is defined.
- No ordinary user receives direct permissions as a shortcut around role governance.

## 5. Profile and identity data boundaries

The existing `users` table already stores authentication identity fields: `name`, `email`, password hash, verification timestamp, and remember token.

For the first profile iteration:

- Keep `users` as the authentication identity record.
- Use `users.name` as the current common display name; do not duplicate it in a second table without a concrete requirement.
- Do not collect date of birth, home address, phone number, gender, student number, NISN, NIP, or NUPTK merely because a profile page exists.
- Define school-specific teacher/student identity attributes during the separate roadmap item "Teacher/student account verification". Prefer purpose-specific profile records or verified identity records over adding many nullable columns to `users`.
- Do not treat `email_verified_at` as proof that someone is a teacher or student. Email ownership and school identity verification are different facts.

### Open identity decision

The current Fortify login uses email/password and the existing users table requires a unique email. Before implementing the teacher/student verification workflow, confirm whether every student and teacher will have an individual email address suitable for login, or whether the school will issue a separate account identifier. Do not silently infer this from email verification.

## 6. Event-level access boundary

Global RBAC does not replace event membership.

When the Events and event membership/assignment roadmap item is implemented, model explicit membership/assignment records. Expected policy dimensions:

- user and event;
- membership/assignment status (active, revoked; invitations can be specified when workflow is designed);
- event responsibility (for example, event manager/teacher contributor/student contributor);
- contribution eligibility and album-level availability;
- who granted/revoked the assignment and when, for auditability.

Do not reuse global roles as event roles. A teacher can be a manager for one event and a contributor or have no access to another event. A student can contribute only where the event and album explicitly permit it.

Detailed schema and lifecycle are deferred to the roadmap's Events and event membership/assignment item. No event membership migration is proposed in this document.

## 7. Authorization decision order

For protected actions, enforce:

1. Authenticated session.
2. Account status and school-verification state (once the next roadmap item defines them).
3. Global permission via Laravel Gate/permission checks.
4. Resource Policy checks for event membership, ownership, album state, and media state.
5. Explicit visibility/publication policy for media delivery.

Default is deny. Hiding a button in the UI is not authorization.

## 8. Proposed database shape

Subject to confirmation before migrations:

- Spatie role/permission tables for global roles and permissions.
- Existing `users` table remains the authentication identity table.
- No `users.role` string/enum column; it duplicates and constrains the role model.
- No event membership tables in this work item; those belong to the Events roadmap item.
- No student/teacher identity columns until the account-verification design is agreed.
- No migration or seed of a real Super Admin account as part of schema installation. A controlled initial-administrator provisioning procedure must be designed and documented separately.

## 9. Decisions requiring confirmation before implementation

1. Accept the recommended Spatie v8.x RBAC library with Laravel Policies for event/resource scope.
2. Confirm whether users may hold multiple global roles, with each assignment explicitly approved and audited.
3. Confirm whether Documentation Editor is school-wide or assigned per event. This proposal uses school-wide editorial scope, consistent with the current Charter.
4. Confirm the login identifier expectation for students and teachers (individual email versus school-issued account ID); this can be finalized in the next account-verification item, but must be resolved before creating real student accounts.
5. Confirm which profile attributes, if any, are genuinely needed for the MVP beyond the existing name/email fields.

No migrations, production account changes, or role seeders should be run until the design decisions needed for the schema are approved.
