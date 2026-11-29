# Lost & Found — OOP + Admin

The `oop` branch integrates the admin pages from `main` with the OOP application.
PHP 8.0+ and MySQL/MariaDB are required, with PDO MySQL, fileinfo and mbstring enabled.

## Local setup

1. Start MySQL. The default connection is `127.0.0.1:3306`, database
   `lost_and_found`, user `root`, and an empty password (local XAMPP defaults).
   Override `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASSWORD` as needed.
2. Back up an existing database and uploads before upgrading. Pause application
   writes while migrating. Run `C:\xampp\php\php.exe database\migrate.php` from
   the project directory. This creates a fresh schema or upgrades either old
   branch, including images, reference counts, account flags and claimed status.
   Re-running the migration is safe. Use this entry point instead of manually
   applying the historical SQL files in `database/migrations`.
3. For an upgrade from `main`, retain its `uploads/` directory during migration.
   Legacy images are copied to `public/uploads/` under MIME-derived filenames;
   original files and old database image columns are preserved. Missing or invalid
   legacy images are reported rather than deleting their references.
4. Run `C:\xampp\php\php.exe -S 127.0.0.1:8093 -t .` from this directory,
   or serve this project through XAMPP Apache. Open `/public/index.php`; the project
   root redirects there. Serve the project root so both `/public` and `/admin`
   routes are available. PHP's built-in server is for local development only.
5. Sign up normally. The first account becomes an administrator. If an existing
   database has users but no administrator, the next account to sign up becomes
   administrator. An administrator cannot change their own role or deactivate
   their own account. For an existing database where you need to promote a
   specific account manually, run:
   `UPDATE users SET isAdmin = 1 WHERE email = 'your-admin-email';`
   Log in again and use the Admin dashboard link.

## Functional flow

A signed-in active user submits a lost/found report. Reports start pending and
are visible to their owner and administrators. An administrator approves or
rejects a pending report. Approved reports appear in search and expose the
submitted contact information. An administrator can mark an approved report
claimed, which removes it from public search while keeping its history.

Administrators can manage categories and other users' active/admin flags. Account
activation and roles are rechecked for existing sessions on every request.
Mutation requests require CSRF tokens; users cannot access another owner's
private reports or delete their reports. Uploaded files use validated image
extensions. Apache upload-directory rules deny executable filenames.

## Automated verification

Run the CRUD checks against a test database:

```powershell
$env:DB_PORT = '3307'  # or the port of your test MySQL instance
$env:DB_NAME = 'lost_found_oop_test'
C:\xampp\php\php.exe database\migrate.php
C:\xampp\php\php.exe tests\test_crud.php
```

The CRUD suite uses connection-local temporary tables and exits nonzero on failure.
For HTTP/database checks, start the PHP server with the same environment, then run:

```powershell
$env:TEST_BASE_URL = 'http://127.0.0.1:8093'
python tests\e2e.py
```

The Python suite requires `requests` and the MySQL CLI (`MYSQL_BIN` can override
its XAMPP path). It requires a database name ending `_test` and creates uniquely
named fixtures, cleaning up its own records/files afterwards. Do not run it
against a shared live server. It verifies authentication, public/admin pages,
CSRF and ownership checks, report validation, uploads, image deduplication and
cleanup, approval/rejection/claiming, categories, profiles, role changes,
deactivation, pagination and logout.

## Verification on 2026-11-24

- All application PHP files passed syntax checks.
- 10 CRUD assertions and 62 HTTP/database checks passed.
- Fresh migration and repeat migration passed on MariaDB 10.4.32.
- Migration from the `main` database dump passed twice, preserved all 3 users
  and 14 reports, and accepted the claimed status afterward.
- Browser demo used separate user/admin sessions: a lost wallet progressed to
  claimed; found keys were approved and appeared publicly with contact details.
- Browser error log for the demo returned no errors.

The verification instance uses MySQL port 3307 and PHP port 8093. The existing
XAMPP MySQL instance on 3306 did not complete startup, so it was not migrated.
Its original data files were not edited. Migrate that database after its service
is healthy; the isolated verification database is not a replacement for it.

No changes were pushed to GitHub. The local browser demo data is test-only.
