# Assumptions

## 2026-12-03

- Single company is assumed until Q1 is answered. The `company_id` convention will be retained on business tables.
- Semi-monthly periods are assumed until Q2 is answered.
- Statutory tables and pay rules remain empty. Payroll computation is blocked until approved rows exist.
- Leave types remain deferred until Q5 is answered.
- Portal notification email is assumed; PDF attachment remains OFF until Q6 is answered.
- One QR scanner station is assumed until Q7 is answered.
- Production hosting remains deferred until Q8 is answered.
- The pilot and parallel-run scope remains one department and at least two cycles until H1/H2 confirm otherwise.
- Laravel 11.57.2 is used to preserve the mandatory framework. Composer found five framework advisories and the scaffold used an explicit audit-block exception; remediation is a release-blocking task.
- The local runtime uses PHP 8.4.26 for the initial skeleton. Production must use an approved PHP 8.3-compatible runtime unless R1 is formally changed.
