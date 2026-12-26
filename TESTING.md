# Testing and verification

## Automated checks available

The repository does not currently include a Composer test framework, Node test runner, or browser/E2E suite. These checks validate syntax only; they do not prove database, payment, authorization, or browser behavior.

```sh
find . -type f -name '*.php' -print0 | xargs -0 -n1 php -l
node --check assets/js/main.js
docker build -t luxe-co-events:local .
```

The Docker build additionally validates the container build context and PHP extension installation when registry access is available. It does not verify application readiness or connect to production services.

## Local functional verification

Configure an isolated database, import the baseline SQL, and apply both migrations as described in [README.md](README.md). Then exercise these flows in a browser using development data:

1. Open the home page, browse services/categories, and confirm images and navigation resolve.
2. Submit a valid planning inquiry and check that the intended records and private upload references are persisted.
3. Register, sign in, sign out, and verify invalid credentials, CSRF failures, and rate limiting.
4. Review account profile, planning details, bookings, payment history, and password change.
5. Add a service, check server-calculated totals, submit checkout, and verify booking/cart state.
6. Complete PayPal sandbox approval/capture; test cancel, invalid order association, duplicate capture, and API failure.
7. Sign in as an administrator and exercise booking status changes, services/categories, gallery, testimonials, users, planner/wedding-plan records, and payment review.
8. Verify private uploads cannot be fetched directly or by another user's session.
9. Verify the interface at 320, 375, 390, 430, 768, 1024, 1280, 1440, and 1920 CSS-pixel widths, keyboard-only navigation, and reduced-motion settings.

Do not use real customer/payment data for local checks.

## Deployment verification

Use an isolated Vercel Preview deployment and non-production database/PayPal sandbox credentials. Verify `/health.php`, shared sessions across requests/instances, public and admin routes, upload storage behavior, PHP error logging, and payment persistence. Preview testing cannot establish that local filesystem uploads are production-safe; persistent storage remains a release blocker.

## Results currently verified

- All PHP files passed `php -l` after the current security and deployment edits.
- `node --check assets/js/main.js` passed.
- Local MySQL readiness returned `{"status":"ok"}`; both additive session/auth-rate-limit migrations were applied to the local database.
- Browser smoke checks passed for the home page, services page, customer login/register tabs, password visibility toggle, planning-inquiry modal, and admin login page.
- The home page had no horizontal overflow at 320, 375, 390, 430, 768, 1024, 1280, 1440, or 1920 CSS pixels; all rendered image elements loaded at the time of the check.
- The services page had no horizontal overflow at 320, 375, 390, 430, 768, 1024, 1280, 1440, or 1920 CSS pixels; its category images loaded, no remote placeholder image was rendered, and the browser reported no page errors or failed requests.
- Category services loaded database-backed names and service imagery; the details modal returned the selected service, exposed a working full-detail link, and did not produce browser JavaScript errors. Anonymous add-to-cart was rejected with the server's login-required feedback.
- A valid service detail route returned HTTP 200; invalid category and service routes returned HTTP 404. The category page had no horizontal overflow at 320, 375, 390, 430, 768, 1024, 1280, 1440, or 1920 CSS pixels, and all requested page assets returned successfully.
- The admin login page had no horizontal overflow at 320, 375, 768, or 1440 CSS pixels.
- The local gallery table has one active row whose referenced image file is absent. The page now omits that broken image and displays its empty state rather than introducing replacement gallery records.
- The Docker build could not run because the Docker daemon was unavailable. PayPal transactions, full MySQL-backed customer/admin workflows, Vercel Preview, complete responsive testing of every route, Lighthouse, and E2E tests remain unverified. Do not report performance scores or production readiness until measured.
