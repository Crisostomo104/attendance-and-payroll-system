# HRMS and Payroll PH - Build Plan

## Status

Implementation status: **FOUNDATION IN PROGRESS**. The PayTrust dashboard, initial authentication, MFA enforcement, and first-admin provisioning are implemented. The HRMS modules are not complete, and this is not a production release.

## Implemented foundation

- PayTrust-branded dashboard with honest empty states and no sample HR/payroll records.
- Fortify sign-in, inactive-user rejection, login and MFA rate limits, and authenticator-based two-factor setup/challenge.
- Public registration and password reset disabled; first administrator is provisioned interactively through `paytrust:admin:create`, with no default account or password.
- Temporary passwords must be changed before workspace or two-factor setup; local demo account provisioning is an explicit, environment-guarded command and is not part of the default seeder.
- Spatie roles/permissions seeded for the initial system-admin, HR-manager, and employee roles.
- Draft public privacy, terms, and cookie pages with an essential-cookie notice and a source-based third-party inventory; legal operator identity and production privacy decisions remain open.
- User public ULIDs and normalized email addresses; two-factor secrets and recovery codes are excluded from model serialization.
- Base, two-factor, permissions, and identity migrations run successfully against the isolated local MySQL database.
- Focused authentication and admin-provisioning feature tests pass on SQLite in-memory.

No employee directory, attendance, requests/approvals, payroll, statutory calculation tables, reports, audit-chain implementation, or real-time collaboration workflows are complete.

## Phase 0 - Foundation

- [ ] A1: architecture boundaries and contracts
- [ ] A2: complete MySQL schema, migrations and append-only audit grants (initial auth/identity migrations only)
- [ ] A3: threat model and permission matrix
- [ ] A8: approved design tokens and component kit
- [ ] A12: CI, environments, rollback and backup procedure

## Open release blockers

- Composer audit is clean on Laravel 12.75.0 after the approved dependency remediation; application-level security gates and the independent review remain outstanding.
- Phase 0 remains open until the complete schema and audit controls, architecture contracts, permission matrix, threat model, component demo, CI, backup, and rollback procedures are approved and verified.
- The HRMS feature phases and independent security review are outstanding.

## Build order

Phase 1 Core and Security, Phase 2 Attendance, Phase 3 Requests, Phase 4 Payroll, Phase 5 Delivery and Reports, Phase 6 Hardening, Phase 7 Pilot and Parallel Run, Phase 8 Go-Live and Hypercare.
