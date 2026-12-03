# Entity Relationship Draft

Phase 0 schema follows the HRMS and Payroll PH specification:

- Identity: users, roles, permissions, model_has_*
- Employees: employees, departments, positions, documents, salary_structures, bank_accounts
- Attendance: shifts, employee_shifts, qr_tokens, scanner_stations, scan_attempts, attendance_sessions, attendance_logs, attendance_corrections
- Requests: requests, request_approvals, leave_types, leave_balances, leave_ledger
- Payroll: statutory_tables, statutory_rows, pay_rules, payroll_periods, payroll_runs, payroll_items, payroll_item_lines, payslips, adjustments
- Controls: approvals, exception_flags, email_logs, settings, audit_logs

Every new business table has nullable `company_id` and a unique ULID `public_id`. Foreign keys use `ON DELETE RESTRICT` unless a narrower rule is specified. Existing Laravel and Spatie tables remain as versioned framework/authorization support.

## Implemented schema

- `departments`: company scope, unique department name, and optional restricted parent reference.
- `positions`: company scope and a restricted department reference; position names are unique within a department.
- `employees`: company scope, employee number unique within its company (including the initial unassigned-company scope), optional one-to-one portal user, profile fields, department/position references, employment type, hire/termination dates, status, creator, and Finance activator. Public routes use `public_id`.
- Employee extensions: supervisor relation, encrypted-at-application-layer government identifier columns, private documents, effective-dated salary structures, and bank account history.
- Attendance: shifts and assignments, hashed QR tokens, registered scanner stations, replay-resistant scan-attempt records, attendance sessions/logs, and separate correction records.
- Requests: leave, overtime, and other request records with approval steps, leave types/balances/append-only ledger, and annual holidays.
- Payroll: effective-dated statutory tables and pay rules, periods, runs, centavo-valued payroll items and lines, immutable payslip snapshots, adjustments, and exception flags.
- Controls: generic maker-checker approvals, payslip email delivery logs, and application settings (`setting_key` avoids the reserved SQL identifier `key`).
- `audit_logs`: actor and role snapshot, company scope, action/subject, redacted old/new profile values, hashed IP metadata, previous hash, and row hash. Database triggers reject update/delete; the singleton `audit_log_heads` row serializes appends. New rows include company scope in the hash; legacy rows retain their original hash calculation.

The HRMS business-table schema is introduced in one additive migration while earlier Laravel migrations remain as version history. It targets the existing `hrms_payroll` database; no second database or destructive replacement is required. `company_id` is nullable for the single-company v1, and the current user `is_active` field remains the account-status representation.

No statutory rates or pay-rule examples are seeded. Those values must be imported from verified, effective-dated government/company sources and approved before payroll computation. Application workflows, effective-attendance calculation, authorization, maker-checker enforcement, private file handling, rate administration, and report screens remain to be implemented; schema presence does not mean those modules are operational.
