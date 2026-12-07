# PostgreSQL Application Database Verification — 2026-12-07

Sanitized summary of the operator-provided verifier output. No database password or secret material is included.

## Result

**PASS**

| Check | Observed value |
|---|---|
| Authenticated role | `galeri_app` |
| Connected database | `galeri_sekolah` |
| Server address | `127.0.0.1` |
| Server port | `5432` |
| Credential file | `/root/galeri-sekolah-db.env` |
| File owner/group | `root:root` |
| File mode | `0600` |

The verifier reported:

```text
DATABASE CHECK PASSED. Password was not displayed.
```

## Security notes

- The generated application password was not exposed in the supplied terminal output.
- The application credential file is root-owned and mode 0600.
- PostgreSQL was previously verified to listen only on localhost.
- The password must not be committed to this public Git repository or pasted into chat.

## Next step

Install Nginx with the repository's loopback-only installer. The site should listen only on `127.0.0.1:8080` and `[::1]:8080` for later Cloudflare Tunnel ingress. Do not open port 8080 on the LAN or internet.
