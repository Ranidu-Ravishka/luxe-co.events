# Security

## Release status

The application has received targeted security hardening, but it has **not** completed a full security audit or end-to-end verification. Do not treat this document as a security certification or deploy publicly until the release blockers below are resolved.

## Implemented protections

- Database and PayPal credentials are read from process environment variables rather than hard-coded in application configuration.
- Production configuration rejects local/default database settings and requires an HTTPS `APP_URL` and database-backed sessions.
- PHP sessions use strict mode, HTTP-only/SameSite cookies, secure cookies in production, inactivity expiration, and session ID regeneration in authentication flows.
- Shared CSRF helpers are used in state-changing flows; admin forms and same-origin mutating fetch requests receive token protection.
- Passwords use `password_hash()` and `password_verify()`.
- Customer and administrator login failures are throttled by hashed identifiers using the `auth_rate_limits` migration.
- Upload validation checks server-observed MIME type, size, and randomized filenames for the hardened upload flows. Private planning files are served through an authenticated handler.
- Admin booking confirmation checks completed payment records. Payment state is verified server-side with PayPal and persisted before success is shown.
- The unauthenticated administrator bootstrap endpoint and other unsafe setup/debug/payment routes were removed. Use the CLI-only `bin/create-admin.php` utility for administrator creation.
- The PHP configuration and container add non-disclosure/security headers; Caddy denies direct requests to configuration, SQL, log, and private-upload paths.

## Required before production

1. **Rotate any PayPal credentials previously committed to Git history.** Removing or replacing a current file does not invalidate historical credentials. Review repository history privately; do not paste credential values into issues or logs.
2. Implement persistent object storage for public and private uploads. Do not rely on Vercel container files for durable data.
3. Provision a managed database, use a least-privilege account, configure TLS/CA verification where supported, and apply/test the required migrations after a backup.
4. Configure production secrets only in the hosting platform. Never set PayPal live mode without the owner's explicit approval and verified production credentials.
5. Review the full Git history and existing database seed/content for sensitive or non-production data.
6. Test authentication, authorization, uploads, inquiry/booking, payment capture/cancellation, administrator actions, and database failure behavior against a staging deployment.

## Remaining limitations

- There is no Content Security Policy yet; inline scripts/styles and external CDN resources must be inventoried before an enforceable policy can be introduced.
- Rate limiting is identifier-based, not a complete IP/device abuse-control system.
- The full set of legacy routes has not received route-by-route security regression tests. Output escaping, request validation, and authorization still require review across all content-management flows.
- Local filesystem uploads remain in place. PHP hardening does not make these files persistent in a serverless/container deployment.
- No production database, live PayPal configuration, persistent storage service, or monitoring provider has been connected.

## Reporting

Do not report security vulnerabilities publicly. Contact the repository owner privately with affected routes, impact, and reproducible steps. Do not include credentials, payment tokens, personal data, or production database contents in a report.
