# PayTrust HRMS & Payroll

PayTrust is a Laravel-based HRMS and payroll system for the Philippines. The project is under active development and is **not a complete HRMS or production release**.

## Current implementation

- PayTrust-branded dashboard with explicit empty states; it does not display fabricated employee or payroll data.
- Public editorial landing page at `/`; sign-in remains at `/login`, with the two-factor-protected dashboard at `/dashboard`.
- Administrative sign-in with disabled public registration and password resets.
- Inactive-account login blocking, rate-limited sign-in and two-factor challenges.
- Required authenticator setup before opening the workspace.
- Newly provisioned accounts are redirected to a mandatory password-change flow before workspace or two-factor setup.
- Interactive CLI provisioning for the first system administrator; there are no seeded users or default credentials.
- HR can link an active, pre-created Employee account to a profile; after Finance activation, that account can view its own limited profile.
- ULID public user identifiers, normalized email addresses, and initial role/permission definitions.
- Draft privacy, terms, and cookie pages with an essential-cookie notice; operator identity and production privacy settings still need completion.

Employee self-service beyond the basic profile, attendance, requests and approvals, payroll calculations, statutory tables, reports, and collaborative real-time workflows are not implemented yet.

## Requirements

- PHP 8.3 or later
- Composer
- MySQL 8+
- Node.js and npm

On Windows, verify the PHP runtime used by XAMPP with `C:\xampp\php\php.exe -v`; it must be PHP 8.3 or later. A different PHP version on the command-line `PATH` does not update the PHP module used by Apache. Do not bypass Composer's platform check to run this project on an older PHP version.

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

The admin command prompts for a name, email, and a strong temporary password. Use a unique password manager-generated password; the password is hidden during entry. On first sign-in, the user must change it before completing authenticator setup or accessing the dashboard.

For local development only, `php artisan paytrust:demo-accounts:create` creates the requested employee and HR demo users after roles have been seeded. The command refuses non-local application environments and non-local MySQL hosts, asks for a temporary password without echoing it, and marks every account to change that password before entering the workspace. Do not copy these demo accounts to production.

## Runtime configuration

Technical configuration is supplied through `.env` and Laravel's `config/` files, not a generic database settings table. Defaults use file cache (`CACHE_STORE=file`), file sessions (`SESSION_DRIVER=file`), and synchronous queue execution (`QUEUE_CONNECTION=sync`). These defaults do not require the removed cache, session, or jobs tables. An explicit database-backed driver requires its tables to be present before the application uses it.

Business policies such as leave accruals and statutory rates are not environment variables. They belong in the corresponding typed HRMS records when those modules are implemented; no unverified policy values are supplied as defaults.

Run the application tests with:

```text
php artisan test
```

## Cloudflare Turnstile and Brevo

Sign-in uses Cloudflare Turnstile with mandatory server-side Siteverify validation. The ignored local `.env` is configured with Cloudflare's development test keys; these always-pass keys are for local testing only and must never be used in production. Provision a real site key and secret key in the deployment environment, set the expected hostname, and keep production context verification enabled.

TLS certificate validation stays enabled for Siteverify. If PHP does not use a trusted system CA store, set `TURNSTILE_CA_BUNDLE` in `.env` to a valid CA bundle file; leave it unset on runtimes with a correctly configured trust store.

The default mailer is Brevo SMTP. Add the Brevo SMTP login and SMTP key to the local `.env` or deployment environment, and set `MAIL_FROM_ADDRESS` to a sender verified in Brevo. Do not send credentials in chat or commit them to source control. The application has not sent a real email; no SMTP credentials were provided.

## Security and release status

The lockfile is on Laravel 12.75.0 after the approved major-version upgrade; Composer audit reports no remaining dependency advisories. Three unused direct requirements were removed after checking the application and development scripts; test tooling remains installed where the Laravel test harness requires it. This does not constitute production readiness or an independent security-review approval; authorization, audit, privacy, and payroll controls remain incomplete.

See [docs/PLAN.md](docs/PLAN.md), [docs/architecture.md](docs/architecture.md), and [docs/design.md](docs/design.md) for implementation status and design constraints.
