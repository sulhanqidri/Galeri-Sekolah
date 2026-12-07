# Security and Privacy Baseline

## 1. Data classification

| Data | Classification | Default access |
|---|---|---|
| Public event description | Public | Everyone |
| Approved public derivative | Public, subject to school approval | Everyone |
| Internal event media | Restricted | Authenticated authorized users |
| Original media master | Restricted archive | Designated staff/admin |
| Student/teacher account data | Personal data | Authorized administrators |
| R2 credentials and application secrets | Secret | Server-side secret store only |
| Audit logs | Restricted | Authorized administrators |

## 2. Student and school privacy

- Obtain school approval and the required consent/permission before publishing identifiable student media.
- Apply the school's policy for students who must not be publicly shown.
- Do not publish sensitive contexts, personal documents, attendance lists, private conversations, or precise location data.
- Public derivatives must have unnecessary EXIF metadata removed.
- Avoid displaying full student names by default.
- Provide a documented process for reporting and reviewing a privacy concern and taking media offline where appropriate.
- Define retention and deletion rules with school leadership before production.
- Do not use student media for face recognition, biometric profiling, or unrelated model training.

## 3. Authentication and authorization

- Accounts must be provisioned or verified by an authorized school process.
- Enforce least privilege.
- Check both role and event-level assignment/membership.
- Students may contribute only to events/albums opened to them.
- Teachers may moderate only where explicitly assigned.
- Only authorized editors/admins may approve or publish media.
- Deny access by default; do not rely on hidden UI controls.

## 4. Upload security

- Only authenticated users may request upload authorization.
- Validate extension, detected MIME type, file signature, size, dimensions, duration, and successful decoder parsing.
- Treat browser-provided metadata as untrusted.
- Generate random object keys; never use a user-supplied path as the storage key.
- Use short-lived, object-specific presigned URLs and narrow storage permissions.
- Keep R2 access key and secret key exclusively on the backend.
- Use strict CORS origins and required methods/headers.
- Apply per-user, per-event, and project-wide quotas.
- Rate-limit upload URL issuance and completion endpoints.
- Store new uploads in quarantine until validation is complete.
- Clean abandoned multipart uploads and expired reservations.
- Do not make uploaded files publicly accessible before approval.
- Consider malware scanning where operationally feasible before production.

## 5. Application security

- Enforce HTTPS.
- Protect state-changing requests against CSRF where applicable.
- Use secure, HTTP-only, SameSite cookies.
- Apply password hashing and account lockout/rate limits.
- Keep dependencies patched.
- Validate and authorize every download.
- Prevent mass assignment and insecure direct object references.
- Record approval, rejection, deletion, permission changes, and quota overrides in audit logs.
- Never log passwords, tokens, presigned URLs, or secret credentials.

## 6. Public repository safety

This repository is public. Never commit:
- `.env` or environment-specific secret files.
- Cloudflare API tokens, R2 access keys, or secret keys.
- Database credentials or private keys.
- Real student/teacher personal data.
- Original student photographs or videos.
- Production database dumps or backups.
- Presigned URLs or private media URLs.

Use placeholders in documentation and sanitized synthetic fixtures in tests.

## 7. Backup and recovery

- Back up PostgreSQL separately from object storage.
- Maintain an independent backup of irreplaceable original media masters.
- Verify backup integrity and perform restore tests.
- Define recovery objectives with school management.
- Never assume a second bucket in the same account is a complete independent backup.

## 8. Incident handling

A suspected exposure of private student media must trigger:
1. Restrict or disable the affected media access.
2. Preserve relevant audit evidence without spreading the media.
3. Notify the designated school administrator.
4. Identify affected objects and access scope.
5. Rotate affected credentials if a secret was exposed.
6. Document remediation and review the control failure.
