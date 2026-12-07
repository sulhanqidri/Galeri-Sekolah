# Verify PostgreSQL Application Database

Run after `scripts/create-application-database.sh` has completed.

```bash
cd /root/Galeri-Sekolah
bash scripts/verify-application-database.sh
```

The verifier reads the root-only credential file, checks its ownership and permissions, authenticates as `galeri_app`, and prints the current role/database and server address. It never prints the password.

If the credential file is missing, run:

```bash
bash scripts/create-application-database.sh
```

Do not run the creation script again if the role/database already exists; it intentionally refuses to overwrite existing objects.
