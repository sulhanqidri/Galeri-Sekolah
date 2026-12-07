# PostgreSQL Application Database Setup

## Purpose

Create a dedicated PostgreSQL database and login role for the Laravel application. The application must not use the PostgreSQL `postgres` superuser.

## Names

- Database: `galeri_sekolah`
- Application role: `galeri_app`
- Host: `127.0.0.1`
- Port: `5432`

## Run

From the cloned repository as root:

```bash
cd /root/Galeri-Sekolah
bash scripts/create-application-database.sh
```

The script:
1. Verifies it is run as root.
2. Checks PostgreSQL is active.
3. Refuses to overwrite an existing role/database or credential file.
4. Generates a random 256-bit password.
5. Creates a non-superuser login role with no role/database creation privileges.
6. Creates the application database owned by that role.
7. Tests password authentication over IPv4 loopback.
8. Saves connection variables to `/root/galeri-sekolah-db.env` with mode `0600`.
9. Does not print the generated password.

## Secret handling

- Do not `cat`, paste, upload, or commit `/root/galeri-sekolah-db.env`.
- Keep the file on the server until the Laravel deployment is prepared.
- During deployment, transfer its connection values into the application's protected `.env`.
- Never put the file in the Git working tree.
- If the script stops partway through, do not blindly rerun it. Inspect the role, database, and root-only credential file first.

## Validation

A successful script ends with a query showing:
- `current_user = galeri_app`
- `current_database = galeri_sekolah`

PostgreSQL must continue listening only on loopback. Do not open port 5432 in a firewall or router.
