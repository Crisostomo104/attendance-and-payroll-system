# Privacy and third-party inventory

## Current preview

- The sign-in form collects only work email, password, optional remember-me choice, and the configured Turnstile response. There is no public registration or employee-data form.
- The authentication foundation stores account name/email, a password hash, encrypted two-factor credentials, and session/security metadata. Do not use real employee or payroll data in this preview.
- The only browser-side third party found in the app is Cloudflare Turnstile on sign-in when enabled. The server verifies its token through Cloudflare Siteverify.
- Brevo is configured as a server-side SMTP mailer; no Brevo browser SDK is used. Actual delivery remains unverified.
- The landing photograph is served from the local `public/images` directory. No analytics, advertising, or marketing SDK was found in the application source.
- The session cookie is necessary for authentication and CSRF handling. Remember-me is user-selected. The cookie notice remembers dismissal only in tab-scoped `sessionStorage`.
- A required blanket consent checkbox is intentionally not added to sign-in: the form authenticates an existing account, and consent is not presumed to be the correct legal basis for employment processing. The privacy notice and terms are linked at sign-in instead.

## Before production

The responsible legal entity, jurisdiction, privacy contact/DPO, lawful bases, data-subject request process, retention schedule, provider agreements and transfer safeguards must be confirmed. Verify actual cookie and Turnstile behavior against the production keys and browser configuration. Do not collect real HR/payroll information until these items and the remaining security controls are approved.

This is an implementation inventory, not legal advice, a privacy impact assessment, or a compliance certification.
