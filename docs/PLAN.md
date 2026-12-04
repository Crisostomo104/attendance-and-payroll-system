# HRMS and Payroll PH - Build Plan

## Status

Implementation status: **FOUNDATION IN PROGRESS**. The PayTrust dashboard, initial authentication, MFA enforcement, first-admin provisioning, and the first Employee Master slice are implemented. The HRMS modules are not complete, and this is not a production release.

## Implemented foundation

- PayTrust-branded dashboard with honest empty states and no sample HR/payroll records.
- Fortify sign-in, inactive-user rejection, login and MFA rate limits, and authenticator-based two-factor setup/challenge.
- Public registration and password reset disabled; first administrator is provisioned interactively through `paytrust:admin:create`, with no default account or password.
- Temporary passwords must be changed before workspace or two-factor setup; local demo account provisioning is an explicit, environment-guarded command and is not part of the default seeder.
- Employee Master first slice: HR profile create/update, company-scoped directory, ULID URLs, and Finance-only activation by a different user.
- Employee account linking: HR may link an active pre-created Employee account to one profile; the employee can view the limited profile only after Finance activation. Account provisioning and profile changes initiated by employees remain unimplemented.
- Append-only audit rows cover employee creation, updates, and Finance activation; sensitive profile values are redacted from audit snapshots and `paytrust:audit:verify` checks the hash chain.
- Spatie roles are seeded for Employee, Supervisor, HR Officer, Payroll Officer, Finance Approver, IT Admin, Auditor, and legacy HR Manager/System Admin names. Employee directory permissions are separated between HR and Finance.
- Draft public privacy, terms, and cookie pages with an essential-cookie notice and a source-based third-party inventory; legal operator identity and production privacy decisions remain open.
- User public ULIDs and normalized email addresses; two-factor secrets and recovery codes are excluded from model serialization.
- Base, two-factor, permissions, identity, employee/audit, and HRMS business-table migrations run successfully against local MariaDB (`hrms_payroll`).
- HRMS schema verification found 49 tables, 30 HRMS business tables, intact table checks, and no seeded employee or unverified statutory/pay-rule data.
- The new cleanup and consolidation migrations remove generic `settings` and duplicate leave-balance snapshots, remove cache/session tables when non-database backends are selected, combine approval records, and keep payroll component details only in `payroll_item_lines`. Destructive cleanup/consolidation guards refuse to proceed when affected tables contain rows. Runtime defaults now use file cache, file sessions, and synchronous queue execution; technical configuration stays in Laravel config and `.env`, while business policies remain typed records. A standalone 43-table import script is prepared at `database/sql/hrms_payroll_updated.sql`, with 14 migrations recorded as applied across six logical rollback batches. It is pending user import into `hrms_payroll_updated`; the existing `hrms_payroll` database remains untouched. The import and live MariaDB compatibility are not yet verified, and the application's database connection has not been switched.
- Focused authentication, employee workflow, and audit-chain feature tests pass on SQLite in-memory.

Employee Master requirements EMP-02 through EMP-06 (government IDs, compensation and bank-change approvals, private documents, and termination access revocation) now have schema foundations but their application workflows are not implemented. Supervisor workflows, attendance, requests/approvals beyond employee activation, payroll calculations, statutory table administration, reports, and real-time collaboration workflows are also not complete.

## Phase 0 - Foundation

- [ ] A1: architecture boundaries and contracts
- [x] A2: spec-aligned HRMS business-table baseline schema, additive Laravel migration, foreign keys, effective-date fields, centavo-valued payroll data, and append-only triggers for evidence tables.
- [ ] A2: restrict database grants for append-only audit/evidence tables and verify the operational grant model.
- [ ] A3: threat model and permission matrix
- [ ] A8: approved design tokens and component kit
- [ ] A12: CI, environments, rollback and backup procedure

## Open release blockers

- Composer audit is clean on Laravel 12.75.0 after the approved dependency remediation; application-level security gates and the independent review remain outstanding.
- Phase 0 remains open until the complete schema and database-level audit grants, architecture contracts, permission matrix, threat model, component demo, CI, backup, and rollback procedures are approved and verified.
- The HRMS feature phases and independent security review are outstanding.

## Build order

Phase 1 Core and Security, Phase 2 Attendance, Phase 3 Requests, Phase 4 Payroll, Phase 5 Delivery and Reports, Phase 6 Hardening, Phase 7 Pilot and Parallel Run, Phase 8 Go-Live and Hypercare.
