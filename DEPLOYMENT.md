# Free InfinityFree deployment

The `oop` branch is configured to deploy to InfinityFree over explicit FTPS when the GitHub Actions workflow is enabled. The workflow deploys the repository into `/htdocs/`, routes the public site through `public/`, and keeps the database settings in a generated, ignored config file.

## 1. Create the InfinityFree site and database

1. Create a free InfinityFree hosting account and a site/subdomain.
2. In the hosting control panel, create a MySQL database and user.
3. Import the project's schema from `database/schema.sql` using phpMyAdmin. It defines the users, categories, image references, and reports tables.
4. Apply the migration scripts in `database/migrations/` if your imported schema does not already include those columns. Do not import local database credentials into the repository.

## 2. Add GitHub Actions secrets

In the GitHub repository, open **Settings → Secrets and variables → Actions → New repository secret** and add:

| Secret | Value |
| --- | --- |
| `FTP_SERVER` | `ftpupload.net` (or the FTP hostname shown by InfinityFree) |
| `FTP_USERNAME` | FTP username from the hosting control panel |
| `FTP_PASSWORD` | FTP password from the hosting control panel |
| `DB_HOST` | MySQL hostname shown in the database details |
| `DB_PORT` | MySQL port shown in the database details (usually `3306`) |
| `DB_NAME` | Full database name shown in the database details |
| `DB_USER` | Database username shown in the database details |
| `DB_PASSWORD` | Database password |

InfinityFree uses explicit FTPS on port 21. The workflow uploads to `/htdocs/` and excludes `public/uploads/` so images uploaded by users remain on the server between deployments.

## 3. Enable deployments

Open **Settings → Secrets and variables → Actions → Variables** and add this repository variable:

| Variable | Value |
| --- | --- |
| `INFINITYFREE_DEPLOY_ENABLED` | `true` |

The first deployment will start on the next push to `oop`, or from **Actions → Deploy to InfinityFree → Run workflow**. Later pushes to `oop` deploy automatically.

The generated production database config is not committed. The root `.htaccess` serves the contents of `public/` and blocks web access to application code and database files.
