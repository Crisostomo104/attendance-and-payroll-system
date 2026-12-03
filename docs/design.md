# Design System Baseline

The UI uses an **Editorial** direction adapted for an operational HRMS, not a marketing site:

- Warm paper-toned surfaces, ink/slate text, fine rules, and deliberate whitespace.
- Editorial display typography for page titles and section headings; readable sans-serif for body copy, controls, and dense tables.
- PayTrust's official logo palette anchors the UI: deep teal `#0F2E3D` for primary ink and actions, Selyo green `#0C8F6B` for brand accents, and blue-gray `#4E6674` for supporting text. On white, the respective text contrast ratios are 14.20:1, 4.07:1, and 6.04:1; use darker green `#086D53` (6.32:1) for small text and controls where the logo green does not meet WCAG AA.
- The official horizontal logo with tagline is used across sign-in, security, and workspace views; the app icon is used for browser and mobile branding.
- Compact role-aware sidebar and top bar, with clear hierarchy for daily operational work.
- Status text always accompanies status color; money and hours use tabular numerals and right alignment.
- Full keyboard access, visible focus, reduced-motion support, and WCAG 2.1 AA contrast.

Interactions use restrained 150-200ms ease-out transitions. The public landing page adds a subtle sub-second hero entrance and transform-only scroll reveals. `prefers-reduced-motion` disables motion and smooth scrolling; frequent keyboard actions do not animate.

## Public landing and dashboard increment

The public root route renders a responsive PayTrust landing page with an editorial hero, locally served Unsplash workplace photography, clear development-preview status, and a roadmap that labels unimplemented modules as planned. It does not claim that HRMS workflows are live.

Public pages link to draft privacy, terms, and cookie policies. The cookie notice describes essential auth/security storage only, has no accept/reject controls for nonexistent analytics cookies, and stores dismissal in tab-scoped `sessionStorage`. Sign-in links to the policies but does not ask for blanket employment-data consent.

The authenticated `/dashboard` route renders a responsive workforce overview with explicit setup and empty states. Summary values remain unavailable until real HRMS data is connected; the page does not show fabricated employee counts or payroll figures. Employee, attendance, request, payroll, and reporting navigation is visibly marked as unavailable and is not wired to routes.

The dashboard is a shell, not a completed HRMS or a production-ready release. The native developer dialog describes the current implementation limits, including the statutory-table prerequisite for payroll calculations.

## Real-time collaboration

Collaborative motion is functional feedback, not decoration. Use consistent presence, active-review/editing, and live state-transition cues only in workflows where simultaneous coordination helps, such as schedules, attendance corrections, and request approvals. Keep the overview dashboard calm and data-driven; do not fabricate online users or animate payroll totals.

Respect role and company boundaries in all presence and update channels. Do not broadcast employee PII, government identifiers, or payroll amounts. Payroll collaboration must preserve maker-checker separation and locked-record immutability. Live updates must remain understandable without motion, announce meaningful changes accessibly, and honor `prefers-reduced-motion`.
