# Entity Relationship Draft

Phase 0 starts with the specification's business tables:

- Identity: users, roles, permissions, model_has_*
- Employees: employees, departments, positions, documents, salary_structures, bank_accounts
- Attendance: shifts, employee_shifts, qr_tokens, scanner_stations, scan_attempts, attendance_sessions, attendance_logs, attendance_corrections
- Requests: requests, request_approvals, leave_types, leave_balances, leave_ledger
- Payroll: statutory_tables, statutory_rows, pay_rules, payroll_periods, payroll_runs, payroll_items, payroll_item_lines, payslips, adjustments
- Controls: approvals, exception_flags, email_logs, settings, audit_logs

Every business table has nullable `company_id`, ULID `public_id`, and foreign keys constrained with `ON DELETE RESTRICT` unless the specification provides a narrower rule.
