# Entity Relationship Draft

Phase 0 schema follows the HRMS and Payroll PH specification:

- Identity: users, roles, permissions, model_has_*
- Employees: employees, departments, positions, documents, salary_structures, bank_accounts
- Attendance: shifts, employee_shifts, qr_tokens, scanner_stations, scan_attempts, attendance_sessions, attendance_logs, attendance_corrections
- Requests: requests, approvals, leave_types, leave_ledger
- Payroll: statutory_tables, statutory_rows, pay_rules, payroll_periods, payroll_runs, payroll_items, payroll_item_lines, payslips, adjustments
- Controls: exception_flags, email_logs, audit_logs

Every new business table has nullable `company_id` and a unique ULID `public_id`. Foreign keys use `ON DELETE RESTRICT` unless a narrower rule is specified. Existing Laravel and Spatie tables remain as versioned framework/authorization support.

## Implemented schema

- `departments`: company scope, unique department name, and optional restricted parent reference.
- `positions`: company scope and a restricted department reference; position names are unique within a department.
- `employees`: company scope, employee number unique within its company (including the initial unassigned-company scope), optional one-to-one portal user, profile fields, department/position references, employment type, hire/termination dates, status, creator, and Finance activator. Public routes use `public_id`.
- Employee extensions: supervisor relation, encrypted-at-application-layer government identifier columns, private documents, effective-dated salary structures, and bank account history.
- Attendance: shifts and assignments, hashed QR tokens, registered scanner stations, replay-resistant scan-attempt records, attendance sessions/logs, and separate correction records.
- Requests: leave, overtime, and other request records with approval steps, leave types, an append-only leave ledger, and annual holidays. Leave balances are derived from ledger entries rather than stored as a second mutable value.
- Payroll: effective-dated statutory tables and pay rules, periods, runs, centavo-valued payroll items and lines, immutable payslip snapshots, adjustments, and exception flags. `payroll_item_lines` is the canonical source for component details; those details are not duplicated in a JSON column on `payroll_items`.
- Controls: one `approvals` table supports both request-step and generic maker-checker records; request steps retain a real `request_id` foreign key, while generic approvals use the subject fields. Payslip email delivery logs remain separate. There is no generic key/value settings table; technical configuration belongs in Laravel config and environment variables, while business policies remain typed records.
- `audit_logs`: actor and role snapshot, company scope, action/subject, redacted old/new profile values, hashed IP metadata, previous hash, and row hash. Database triggers reject update/delete; the singleton `audit_log_heads` row serializes appends. New rows include company scope in the hash; legacy rows retain their original hash calculation.

The HRMS business-table schema is introduced through versioned Laravel migrations. A follow-up cleanup removes the unused generic settings table, the redundant leave-balance snapshot, and cache/session tables when those backends are not database-backed. It refuses to remove any of those tables if they contain rows. The Laravel `migrations` ledger and the role/permission tables remain necessary. `company_id` is nullable for the single-company v1, and the current user `is_active` field remains the account-status representation.

The standalone schema script at `database/sql/hrms_payroll_updated.sql` is pending user import into `hrms_payroll_updated`. The existing `hrms_payroll` database remains untouched; no live import or MariaDB compatibility check has been performed. Runtime defaults use file cache, file sessions, and synchronous queue execution; the application database connection remains unchanged until the updated database is available and confirmed.

## Consolidation decisions

- Remove the mutable leave-balance snapshot; the append-only leave ledger is the source of truth, and a balance is its aggregate.
- Keep rejected scan attempts separate from accepted attendance logs so security evidence does not require an employee/session and can follow its own retention rules.
- Keep payroll items separate from issued payslips: draft calculations can change, while an issued payslip is an immutable snapshot.
- Combine request-step and generic maker-checker records in `approvals`, with an explicit nullable `request_id` foreign key and `step` for request approvals.
- Keep payroll item headers and line details separate, but remove the duplicate `components` JSON source in favor of `payroll_item_lines`.
- Keep `audit_log_heads` separate from `audit_logs`; the head row serializes concurrent hash-chain appends.
- Cache and sessions use files by default; their database tables are retained only when the matching database backend is selected before migration. Queue jobs remain available as optional infrastructure.

No statutory rates or pay-rule examples are seeded. Those values must be imported from verified, effective-dated government/company sources and approved before payroll computation. Application workflows, effective-attendance calculation, authorization, maker-checker enforcement, private file handling, rate administration, and report screens remain to be implemented; schema presence does not mean those modules are operational.
