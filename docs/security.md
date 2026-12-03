# Security and Compliance Baseline

## Implemented in the current foundation

- Fortify sign-in with login and two-factor rate limits; inactive accounts are rejected.
- Confirmed authenticator-based two-factor authentication is required for dashboard access.
- Public registration and password reset are disabled.
- The first system administrator is created through an interactive CLI command; no default user or password is seeded.
- Newly provisioned users must change their temporary password before accessing the dashboard or two-factor setup; the new-password policy requires 14 characters and mixed character classes.
- User public identifiers are ULIDs, email addresses are normalized, and two-factor secrets and recovery codes are hidden from model serialization.
- Spatie system-admin and HR-manager roles and initial employee permissions are seeded.
- A local-only demo-account command refuses non-local environments, requires a local database host, and creates accounts with mandatory password change; it is not part of the default database seeder.
- Laravel Framework is locked to 12.75.0; `composer audit --locked` reports no remaining dependency advisories.
- Sign-in uses Cloudflare Turnstile with server-side Siteverify validation, fails closed on verification-service errors, and keeps TLS certificate verification enabled. Configure a trusted CA bundle through `TURNSTILE_CA_BUNDLE` only when PHP does not use a trusted system CA store.
- JSON request bodies are capped at 1 MiB before route handling, and CR/LF characters are rejected in login email input before Fortify's login throttling and validation.
- Brevo SMTP is configured as the default mailer; actual email delivery remains unverified until real SMTP credentials and a verified sender are provisioned.
- Draft privacy, terms, and cookie pages disclose the current preview scope and the discovered third parties. Sign-in links the policies without treating employment-data processing as blanket consent.
- Session cookies are HttpOnly and SameSite=Lax by default; the optional remember-me cookie is only created when selected. The cookie notice dismissal is held in tab-scoped sessionStorage.

## Required controls not implemented yet

- A Policy for every business model and company/tenant-scoped authorization.
- HMAC-signed kiosk requests, replay protection and timestamp tolerance.
- Private storage for employee documents and scan photos.
- Production HSTS, CSP, and secure-cookie configuration.
- Verified operator legal identity, privacy/DPO contact, applicable lawful bases, data-retention periods, and production privacy/transfer review.
- Append-only MySQL audit tables and restricted application grants.
- Employee, attendance, approval, payroll and reporting controls, including maker-checker separation and locked-record immutability.

Public password recovery is intentionally unavailable while account recovery is being designed. Administrators must use the approved operational recovery process; do not enable public password reset without its security and ownership controls.

The local `.env` uses Cloudflare's public development test keys, which always pass and provide no production bot protection. Replace them with real Cloudflare keys in deployment, configure the expected hostname, and keep context verification enabled.

The previously reported Laravel framework advisories were resolved by the approved Laravel 12 upgrade. Do not release or claim production readiness until all remaining security gates have evidence and human sign-offs.

The public privacy/terms/cookie pages are drafts, not legal advice. Their operator identity and operational privacy details remain incomplete. Cloudflare Turnstile is the only browser-side third party currently integrated; Brevo is server-side SMTP only. No analytics or advertising SDK was found in the application source.
