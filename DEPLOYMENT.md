# Deployment

## Status and constraints

The repository includes a Dockerfile for FrankenPHP/Caddy and is prepared for evaluation with Vercel's container runtime. This is **not a production-ready deployment**: uploads still use the local filesystem and will be lost or unavailable across container instances. Implement and validate persistent object storage before enabling production traffic.

Vercel container support is documented as a beta feature and may have plan, region, build, runtime, or resource constraints. Confirm current requirements in the Vercel dashboard and official container-runtime documentation before relying on it.

## Runtime layout

- Root `Dockerfile` builds PHP 8.3 on FrankenPHP and installs `mysqli`, `curl`, and `fileinfo`.
- `Caddyfile` serves the application from `/app` on port 80 and blocks direct access to sensitive/private paths.
- `php-production.ini` disables displayed errors and sends PHP errors to stderr.
- `/health.php` returns a minimal JSON readiness result after querying MySQL.
- No `vercel.json` is required for this Dockerfile-based container configuration.

Build locally:

```sh
docker build -t luxe-co-events:local .
```

For a local container smoke test, inject environment variables without committing an env file, map port 80, and use a database reachable from Docker. The container's local upload storage is only suitable for disposable testing.

## Vercel setup

1. Import the repository into the owner's Vercel account and confirm the project is using the Dockerfile/container runtime, not a Node.js build preset.
2. Configure Preview and Production variables separately. Never copy live credentials into Preview.
3. Build and deploy a Preview first. Verify routing, `/health.php`, login/session persistence across multiple requests, migrations, and the full PayPal sandbox flow.
4. Do not promote to production until the storage blocker and release checklist below are resolved.

Expected environment configuration:

| Variable | Requirement |
| --- | --- |
| `APP_ENV` | `production` |
| `APP_URL` | Absolute HTTPS origin for the deployment |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Managed MySQL-compatible database; use a least-privilege account |
| `DB_SSL_CA` | Set to a CA file path only if the database provider requires it and that file is available in the container |
| `SESSION_DRIVER` | `database` |
| `PAYPAL_MODE` | `sandbox` for preview; `live` only after explicit owner approval |
| `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET` | Credentials matching the selected PayPal mode |
| `PAYPAL_CURRENCY` | Supported three-letter currency code |

The application reads process environment variables and does not parse `.env` files. Keep credentials in Vercel's encrypted environment-variable settings. Do not echo secrets in build logs or diagnostics.

## Database preparation

1. Create the managed database and a restricted application user.
2. Review the baseline SQL and determine which seed records/content are safe to import. Do not import sample/demo content into production without owner review.
3. Take a restorable backup, then apply `database/wedding_planning.sql` only when initializing a new database. For an existing database, use a reviewed migration plan rather than re-importing the dump.
4. Apply `database/migrations/20261226_create_app_sessions.sql` and `database/migrations/20261226_create_auth_rate_limits.sql` after backing up.
5. Verify the app connects using TLS where supported and that `/health.php` returns HTTP 200. A non-200 readiness response intentionally does not expose connection details.
6. Create the first administrator with the CLI-only `bin/create-admin.php` using securely injected `ADMIN_BOOTSTRAP_*` variables; do not expose those variables to web requests.

No production database migrations or backups have been performed by this work.

## Persistent uploads — required blocker

`includes/upload_helpers.php` and other upload paths currently write to `uploads/`. A Vercel container filesystem is not a persistent, shared object store. Do **not** deploy customer uploads to Vercel until the application:

- uploads new files to a persistent S3-compatible/object-storage service;
- returns and stores stable object keys/URLs for all public media;
- serves guest lists and invitations through authenticated, authorization-checked access (for example signed URLs or a protected download proxy);
- preserves existing tracked assets and database references during migration;
- supports deletion and rollback without deleting source records or losing user data; and
- has tests for MIME, size, access control, storage failures, and object cleanup.

The storage provider, credentials, data migration, and owner approval are not available in this repository. No provider has been selected or implemented.

## Sessions and payment

Database-backed PHP sessions are required for production and need the `app_sessions` table. Apply the session migration before starting containers. Do not rely on container-local session files.

Use sandbox PayPal credentials on Preview and verify order association, server-side amount calculation, capture persistence, duplicate handling, cancellation, and error states. Live payment mode must remain disabled until the owner approves it and supplies verified live credentials. A browser success redirect is not payment proof.

## Release, rollback, and operations

- Keep Preview and Production databases/credentials isolated.
- Confirm automatic/database backups and perform a restore rehearsal before a release.
- Record the current Vercel deployment before promoting a new one; rollback by restoring the prior deployment/alias in Vercel.
- Database changes must be additive and backward-compatible during rollout. Container rollback does not roll back SQL changes or object data.
- Check Vercel/container logs for errors without printing secrets or personal data.
- Confirm contact/legal content, image rights, production email delivery, monitoring, and payment ownership with the project owner.

## Production release checklist

- [ ] Persistent object-storage integration and existing-upload migration verified.
- [ ] Database TLS, least-privilege account, backups, and tested restore configured.
- [ ] Both required migrations applied and verified.
- [ ] Preview routes, health, sessions, auth, admin authorization, and uploads tested.
- [ ] PayPal sandbox checkout/capture/cancellation verified.
- [ ] Historical PayPal credentials rotated.
- [ ] Seed content, legal text, image rights, and business information approved.
- [ ] Security and accessibility review complete; no critical/high findings outstanding.
- [ ] Owner approves production account, domain, payment mode, and traffic switch.
