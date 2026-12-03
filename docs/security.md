# Security and Compliance Baseline

## Implemented in the current foundation

- Fortify sign-in with login and two-factor rate limits; inactive accounts are rejected.
- Confirmed authenticator-based two-factor authentication is required for dashboard access.
- Public registration and password reset are disabled.
- The first system administrator is created through an interactive CLI command; no default user or password is seeded.
- User public identifiers are ULIDs, email addresses are normalized, and two-factor secrets and recovery codes are hidden from model serialization.
- Spatie system-admin and HR-manager roles and initial employee permissions are seeded.
- Sign-in uses Cloudflare Turnstile with server-side Siteverify validation, fails closed on verification-service errors, and keeps TLS certificate verification enabled. Configure a trusted CA bundle through `TURNSTILE_CA_BUNDLE` only when PHP does not use a trusted system CA store.
- Brevo SMTP is configured as the default mailer; actual email delivery remains unverified until real SMTP credentials and a verified sender are provisioned.

## Required controls not implemented yet

- A Policy for every business model and company/tenant-scoped authorization.
- HMAC-signed kiosk requests, replay protection and timestamp tolerance.
- Private storage for employee documents and scan photos.
- Production HSTS, CSP, and secure-cookie configuration.
- Append-only MySQL audit tables and restricted application grants.
- Employee, attendance, approval, payroll and reporting controls, including maker-checker separation and locked-record immutability.

Public password recovery is intentionally unavailable while account recovery is being designed. Administrators must use the approved operational recovery process; do not enable public password reset without its security and ownership controls.

The local `.env` uses Cloudflare's public development test keys, which always pass and provide no production bot protection. Replace them with real Cloudflare keys in deployment, configure the expected hostname, and keep context verification enabled.

The dependency lockfile has unresolved Laravel security advisories. Resolve them before release and confirm the build-spec framework-version constraint before any major-version change. Do not release or claim production readiness until all specified security gates have evidence and human sign-offs.
