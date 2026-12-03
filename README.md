# PayTrust HRMS & Payroll

PayTrust is a Laravel-based HRMS and payroll system for the Philippines. The project is under active development and is **not a complete HRMS or production release**.

## Current implementation

- PayTrust-branded dashboard with explicit empty states; it does not display fabricated employee or payroll data.
- Administrative sign-in with disabled public registration and password resets.
- Inactive-account login blocking, rate-limited sign-in and two-factor challenges.
- Required authenticator setup before opening the workspace.
- Interactive CLI provisioning for the first system administrator; there are no seeded users or default credentials.
- ULID public user identifiers, normalized email addresses, and initial role/permission definitions.

Employee records, attendance, requests and approvals, payroll calculations, statutory tables, reports, and collaborative real-time workflows are not implemented yet.

## Requirements

- PHP 8.3 or later
- Composer
- MySQL 8+
- Node.js and npm

Create and configure the local `.env` file with the application key, URL, database connection, and other environment-specific values. Never commit `.env` or use real secrets in source control.

## Local setup

After configuring a local database and `.env`, generate `APP_KEY` once if it is empty, then:

```text
composer install
npm ci
php artisan migrate --seed
npm run build
php artisan paytrust:admin:create
php artisan serve
```

For a new installation with an empty `APP_KEY`, run `php artisan key:generate` before migrating. Do not regenerate a key after encrypted application data has been created.

The admin command prompts for a name, email, and a strong password. Use a unique password manager-generated password; the password is hidden during entry. Sign in and complete authenticator setup before accessing the dashboard.

Run the application tests with:

```text
php artisan test
```

## Cloudflare Turnstile and Brevo

Sign-in uses Cloudflare Turnstile with mandatory server-side Siteverify validation. The ignored local `.env` is configured with Cloudflare's development test keys; these always-pass keys are for local testing only and must never be used in production. Provision a real site key and secret key in the deployment environment, set the expected hostname, and keep production context verification enabled.

TLS certificate validation stays enabled for Siteverify. If PHP does not use a trusted system CA store, set `TURNSTILE_CA_BUNDLE` in `.env` to a valid CA bundle file; leave it unset on runtimes with a correctly configured trust store.

The default mailer is Brevo SMTP. Add the Brevo SMTP login and SMTP key to the local `.env` or deployment environment, and set `MAIL_FROM_ADDRESS` to a sender verified in Brevo. Do not send credentials in chat or commit them to source control. The application has not sent a real email; no SMTP credentials were provided.

## Security and release status

The current dependency lockfile has unresolved Laravel security advisories. Resolve them before release and review the Laravel-version requirement from the build specification before changing the framework major version. The current authentication foundation is not a substitute for an independent security review or the remaining authorization, audit, privacy, and payroll controls.

See [docs/PLAN.md](docs/PLAN.md), [docs/architecture.md](docs/architecture.md), and [docs/design.md](docs/design.md) for implementation status and design constraints.
