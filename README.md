# Luxe & Co. Events

Luxe & Co. Events is a PHP/MySQL wedding-planning application with a public service catalog, inquiry and booking workflows, customer accounts, PayPal checkout, and an administration area.

## Production status

**This repository is not yet ready for public production deployment.** The Vercel/FrankenPHP container configuration is a deployment baseline, not a production release approval. User uploads are still stored on the container filesystem, which is ephemeral and not shared across instances. Implement and verify persistent object storage before deploying the app to Vercel. PayPal remains sandbox-configured unless the owner separately approves and provisions live credentials. No production database, Vercel account, or persistent storage credentials are included.

Previously committed PayPal credentials must be rotated with PayPal; removing values from the current source tree does not remove them from Git history.

## Technology

- PHP 8.x, MySQL/MariaDB, MySQLi prepared statements
- HTML, CSS, JavaScript, Bootstrap 5, jQuery
- PayPal Orders/Capture API integration
- Optional Docker deployment using FrankenPHP and Caddy

There is no Composer or Node package manifest. The application does not load `.env` files itself; environment variables must be supplied by the shell, hosting platform, or container.

## Structure

```text
admin/                  Administration pages and AJAX handlers
assets/                 Frontend CSS, JavaScript, and images
bin/                    CLI-only administration utilities
database/               Baseline SQL dump and additive migrations
includes/               Configuration, shared layout, auth and request handlers
pages/                  Public pages, account, booking and payment flows
uploads/                Existing public assets and local runtime uploads
Dockerfile, Caddyfile   FrankenPHP/Caddy container setup
health.php              Database-backed readiness check
```

## Local setup

Requirements: PHP 8.1+, MySQL or MariaDB, and PHP extensions `mysqli`, `curl`, and `fileinfo`.

1. Create and load a local database:

   ```sh
   mysql -u root -p -e 'CREATE DATABASE wedding_planning CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
   mysql -u root -p wedding_planning < database/wedding_planning.sql
   mysql -u root -p wedding_planning < database/migrations/20261226_create_app_sessions.sql
   mysql -u root -p wedding_planning < database/migrations/20261226_create_auth_rate_limits.sql
   ```

   Back up existing databases before applying migrations. Review the baseline SQL's sample content before using it to initialize any non-development database.

2. Copy `.env.example` for reference, then provide the variables to PHP through your local environment. At minimum set `APP_ENV=local`, `APP_URL=http://127.0.0.1:8000`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD`. Do not put production credentials in a committed file.

3. Start PHP's development server:

   ```sh
   php -S 127.0.0.1:8000 -t .
   ```

   Open `http://127.0.0.1:8000/`.

4. To create an administrator, set `ADMIN_BOOTSTRAP_USERNAME`, `ADMIN_BOOTSTRAP_EMAIL`, `ADMIN_BOOTSTRAP_NAME`, and a strong `ADMIN_BOOTSTRAP_PASSWORD` in the process environment, then run:

   ```sh
   php bin/create-admin.php
   ```

   This utility is CLI-only and does not create or modify an account if the username or email already exists.

Local sessions default to PHP file sessions. Set `SESSION_DRIVER=database` to exercise the MySQL-backed session handler locally.

## Configuration

See [.env.example](.env.example) for supported variable names and safe placeholders:

- `APP_ENV`, `APP_URL`
- `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, optional `DB_SSL_CA`
- `SESSION_DRIVER` (`file` locally; `database` is required in production)
- `PAYPAL_MODE`, `PAYPAL_CURRENCY`, `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`

The app reads process environment variables directly; `.env.example` is documentation, not a loaded dotenv file. `APP_ENV=production` requires HTTPS `APP_URL`, non-local database credentials, and database-backed sessions.

## Validation

```sh
find . -type f -name '*.php' -print0 | xargs -0 -n1 php -l
node --check assets/js/main.js
```

Additional manual checks and deployment limitations are documented in [TESTING.md](TESTING.md).

## Deployment

The root [Dockerfile](Dockerfile) uses FrankenPHP and [Caddyfile](Caddyfile); Vercel's container runtime is a separate deployment target from ordinary Node.js/PHP function hosting. Read [DEPLOYMENT.md](DEPLOYMENT.md) before building or deploying. Do not run `vercel --prod` until persistent uploads, production database/session configuration, payment approval, and the release checklist are complete.

## License and asset provenance

No repository license file was found. Verify the rights to the existing photography, branding, and other assets before commercial publication.
