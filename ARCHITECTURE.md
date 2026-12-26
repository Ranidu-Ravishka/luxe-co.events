# Architecture

## Current application

This is a traditional, route-per-file PHP application; it has not been migrated to a framework. PHP pages render HTML and use a shared MySQLi connection from `includes/config.php`. The database is MySQL/MariaDB, and the schema/import baseline is `database/wedding_planning.sql`.

| Area | Implementation |
| --- | --- |
| Public website | `pages/` plus shared navigation/footer in `includes/` |
| Customer account | `pages/account.php`, login/registration and request handlers in `includes/` |
| Admin | PHP routes and AJAX handlers under `admin/` |
| Database | MySQLi connection and helpers in `includes/config.php`; SQL dump and additive migrations under `database/` |
| Sessions | PHP sessions; local file storage or MySQL `app_sessions` handler |
| Payments | PayPal order creation/capture routes under `pages/`; server-side verification and transaction persistence |
| Uploads | Validated local uploads under `uploads/`; private planning documents are retrieved through an authenticated route |
| Frontend | Bootstrap, shared CSS/JS, jQuery, and existing static assets |

There is no Composer/Node build, routing framework, ORM, or dotenv loader. Existing direct PHP routes and database relationships are retained rather than replaced with a new framework.

## Request and security flow

1. A PHP route loads `includes/config.php`, which reads process environment variables, connects to MySQL, configures security headers and starts a hardened session.
2. State-changing handlers validate CSRF tokens and authorize the current customer or administrator.
3. Data access uses MySQLi, with prepared statements for user-controlled values in the hardened flows.
4. Customer/admin routes render HTML or JSON and use the shared layout where applicable.
5. Login throttling uses hashed identifiers in `auth_rate_limits`; session records can be shared through `app_sessions`.

Some legacy pages and workflows still need systematic validation and security review. This architecture description is not a claim that every route has equivalent hardening.

## Booking and payment

Checkout recalculates service prices from database records and writes booking data in a transaction. PayPal order creation and capture are server-side; payment success is not inferred from a browser redirect. The integration uses sandbox/live mode selection via environment configuration. A live-payment release still requires owner approval, separately provisioned production credentials, and sandbox-to-production verification.

## Runtime deployment

The optional container uses FrankenPHP/Caddy to serve the PHP application from `/app` on port 80. Caddy denies direct reads of configuration, migration, private upload, and operational paths. `health.php` performs a database readiness query without returning connection details.

Vercel's container runtime can host the PHP process, but it does not make local container files durable or shared. Before Vercel production:

- Move all new uploads to persistent object storage and preserve/verify existing media references.
- Configure a managed MySQL-compatible database with TLS where supported.
- Set `SESSION_DRIVER=database` and apply both additive migrations.
- Inject production secrets through platform environment settings.
- Verify PayPal sandbox flows on the preview deployment; do not enable live mode without approval.

The local upload implementation is still filesystem-based. Therefore Vercel deployment is **blocked for production** until persistent storage is implemented.

## Data and migration policy

`database/wedding_planning.sql` is the baseline import, not an automated production migration system. Files in `database/migrations/` are additive requirements for shared sessions and login throttling. Back up a target database before applying SQL and test restoration/rollback procedures; no production migration has been applied by this work.

The booking schema retains service selection data in legacy text columns. A normalized booking-line migration may be considered later, but should only be planned with data mapping, backups, and rollback support.

## Known boundaries

- User uploads and their path references remain local-file based.
- No object-storage provider, shared session service beyond MySQL, or email delivery service is configured.
- The application does not yet have comprehensive automated integration or browser tests.
- A Content Security Policy has not been enabled because current pages contain inline scripts/styles and third-party assets.
- Database schema sample records and existing content need owner review before public launch.
