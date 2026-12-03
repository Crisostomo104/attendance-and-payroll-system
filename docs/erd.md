# Entity Relationship Draft

Phase 0 starts with the specification's business tables:

- Identity: users, roles, permissions, model_has_*
- Employees: employees, departments, positions, documents, salary_structures, bank_accounts
- Attendance: shifts, employee_shifts, qr_tokens, scanner_stations, scan_attempts, attendance_sessions, attendance_logs, attendance_corrections
- Requests: requests, request_approvals, leave_types, leave_balances, leave_ledger
- Payroll: statutory_tables, statutory_rows, pay_rules, payroll_periods, payroll_runs, payroll_items, payroll_item_lines, payslips, adjustments
- Controls: approvals, exception_flags, email_logs, settings, audit_logs

Every business table has nullable `company_id`, ULID `public_id`, and foreign keys constrained with `ON DELETE RESTRICT` unless the specification provides a narrower rule.

## Implemented first slice

- `departments`: company scope, unique department name, and optional restricted parent reference.
- `positions`: company scope and a restricted department reference; position names are unique within a department.
- `employees`: company scope, employee number unique within its company (including the initial unassigned-company scope), optional one-to-one portal user, profile fields, department/position references, employment type, hire/termination dates, status, creator, and Finance activator. Public routes use `public_id`.
- `audit_logs`: actor and role snapshot, action/subject, redacted old/new profile values, hashed IP metadata, previous hash, and row hash. Database triggers reject update/delete; the singleton `audit_log_heads` row serializes appends.

Government identifiers, salary history, bank details, private documents, attendance, requests, payroll, and other listed tables remain planned and are not represented by these migrations yet.
