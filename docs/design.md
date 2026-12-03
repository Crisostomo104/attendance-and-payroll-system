# Design System Baseline

The UI uses an **Editorial** direction adapted for an operational HRMS, not a marketing site:

- Warm paper-toned surfaces, ink/slate text, fine rules, and deliberate whitespace.
- Editorial display typography for page titles and section headings; readable sans-serif for body copy, controls, and dense tables.
- Indigo remains the PayTrust accent, used selectively for actions and active navigation.
- Compact role-aware sidebar and top bar, with clear hierarchy for daily operational work.
- Status text always accompanies status color; money and hours use tabular numerals and right alignment.
- Full keyboard access, visible focus, reduced-motion support, and WCAG 2.1 AA contrast.

Interactions use restrained 150-200ms ease-out transitions. Frequent keyboard actions do not animate.

## Current dashboard increment

The root route renders a responsive workforce overview with explicit setup and empty states. Summary values remain unavailable until real HRMS data is connected; the page does not show fabricated employee counts or payroll figures. Employee, attendance, request, payroll, and reporting navigation is visibly marked as unavailable and is not wired to routes.

This is a dashboard shell, not a completed HRMS or a production-ready release. The native developer dialog describes the current implementation limits, including the statutory-table prerequisite for payroll calculations.

## Real-time collaboration

Collaborative motion is functional feedback, not decoration. Use consistent presence, active-review/editing, and live state-transition cues only in workflows where simultaneous coordination helps, such as schedules, attendance corrections, and request approvals. Keep the overview dashboard calm and data-driven; do not fabricate online users or animate payroll totals.

Respect role and company boundaries in all presence and update channels. Do not broadcast employee PII, government identifiers, or payroll amounts. Payroll collaboration must preserve maker-checker separation and locked-record immutability. Live updates must remain understandable without motion, announce meaningful changes accessibly, and honor `prefers-reduced-motion`.
