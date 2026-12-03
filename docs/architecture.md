# Architecture

The application is a modular Laravel monolith. Business logic will live in `app/Domain/*`; Blade views and thin controllers serve the current UI; policies enforce every read and write. Add Livewire only when a specific interactive workflow needs it.

## Authentication foundation

Fortify provides sign-in and authenticator-based two-factor authentication. Public registration and password reset are disabled. New system administrators are provisioned interactively with `paytrust:admin:create`; the application does not seed default users or credentials. Newly provisioned users must change their temporary password before reaching the dashboard or two-factor setup. Inactive users are rejected, sign-in and MFA attempts are rate-limited, and dashboard access requires confirmed two-factor authentication. User public IDs are ULIDs, and email addresses are normalized to lowercase.

This is only the initial authentication foundation. Employee-level authorization, company/tenant boundaries, password recovery operations, security audit trails, and the remaining HRMS controls still need implementation and review.

## Public entry and workspace

The public product landing page is served at `/`, sign-in at `/login`, draft privacy/terms/cookie notices at `/privacy-policy`, `/terms-of-service`, and `/cookie-policy`, and the authenticated workspace dashboard at `/dashboard`. A user with a temporary password is routed to `/password/change` before protected routes. Fortify redirects successful sign-ins to the dashboard, where confirmed two-factor authentication is required. The landing page presents future modules as planned and states that no live HR or payroll data is connected.

## Mandatory invariants

- Money is BIGINT centavos throughout PHP, MySQL and JavaScript.
- Public identifiers are ULIDs.
- Server time is authoritative and timestamps are UTC.
- Sensitive fields use Laravel encrypted casts and masked presentation.
- Attendance and payroll snapshots are immutable after lock.
- Audit entries are append-only and hash-chained.

## Real-time collaboration

The database remains the source of truth. Use authenticated, company-scoped WebSocket presence/private channels for live coordination in relevant workflows (scheduling, attendance corrections, and requests/approvals), not across every screen by default. Broadcast minimal identifiers and state/version changes only; never send employee PII or payroll amounts through presence payloads. Authorization is enforced server-side, and collaborative edits must respect record locks, approval separation, and optimistic concurrency.
