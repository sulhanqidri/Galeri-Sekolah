# ADR-0005 — Username and Password Login

**Status:** Accepted for the teacher/student account implementation
**Date:** 2026-12-08

## Context

The current login implementation uses email and password. Requiring every student to own an individual email address creates an unnecessary account dependency and does not match the school's controlled account-provisioning process.

National identity numbers such as NISN, NIP, and NUPTK must not be used as login identifiers.

## Decision

The target login method for school accounts is **Username + Password**.

- The database attribute is `users.username`.
- The login form label is `Username`.
- Users choose their username during one-time account activation.
- Username must be unique and normalized to lowercase.
- Username length is 4–32 characters, using lowercase ASCII letters, numbers, periods, underscores, and hyphens; the first and last characters must be alphanumeric.
- Reserved system names are rejected.
- Username cannot be changed by the user after activation. Administrator correction requires an authorized and audited process.
- `users.name` remains the account display name.
- Email is optional contact data, not a login identifier.
- Public registration and public password recovery remain disabled.
- School identity verification remains separate from account activation and email verification.

The activation flow must validate username availability without disclosing the existence or identity of another account.

Usernames must not encode NISN, NIP, NUPTK, date of birth, phone number, or class. Usernames are not public profile data and must not be included in public gallery responses.

## Consequences

- Fortify's username configuration and login form must use `username`.
- Login rate limiting must use normalized username plus IP and include an IP-wide limit.
- The users migration must allow NULL username while the account is pending, but an account cannot become active without a username.
- A unique database index must protect non-NULL usernames.
- Existing accounts require controlled activation before they can use username login.
- Email remains optional and unique when present.
- Tests must reject email as an alternate login identifier.

## Security boundary

This ADR does not authorize production migrations, account provisioning, role assignment, or public registration. Those activities require the reviewed account-verification migration plan and explicit deployment approval.
