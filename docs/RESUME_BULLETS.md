# Resume Project Description

## Option 1 — Concise (3 bullets, ATS-friendly)

**TaskNova — Full-Stack Team Task & Project Management SaaS**
*HTML5, CSS3, Bootstrap, JavaScript, AJAX, PHP, MySQL* | [github.com/yourusername/tasknova]

- Architected and built a full-stack SaaS platform with email OTP authentication, role-based access control (Admin/Manager/Member), and a Chart.js-powered analytics dashboard, using PHP 8 (PDO) and MySQL with 100% prepared-statement query coverage.
- Implemented an AJAX-driven task management system (search, multi-field filtering, server-side pagination, CSV export, CRUD) using vanilla JavaScript and the Fetch API, eliminating full-page reloads across core workflows.
- Hardened the application against common web vulnerabilities — CSRF tokens on all mutations, XSS-safe output escaping, MIME-verified file uploads, and execution-disabled upload directories — and documented the full system (SRS, ER diagram, deployment guide, manual test plan) for handoff-readiness.

## Option 2 — Detailed (for a project section / portfolio site)

**TaskNova** is a full-stack team task and project management application built to demonstrate production-level engineering practices without relying on a framework to abstract them away.

**Key contributions:**
- Designed a normalized MySQL schema (9 tables) covering users, roles, projects, tasks, notifications, and audit logs, with foreign-key integrity and a full-text search index on tasks.
- Built a complete authentication system from scratch: registration, 6-digit email OTP verification with expiry and resend cooldown, bcrypt password hashing, brute-force lockout, and an OTP-based password reset flow.
- Developed 9 AJAX API endpoints (JSON) powering live search, combinable filters, server-side pagination, CRUD operations, CSV export, and a polling-based notification system — all consumed via vanilla JavaScript, no client framework.
- Enforced role-based access control at the server layer (not just UI hiding) via a reusable `require_role()` guard, verified with adversarial testing (direct endpoint access, crafted requests).
- Designed a distinctive, non-templated UI system (custom color tokens, typography pairing, responsive layout) on top of Bootstrap 5, including a native dark mode persisted per user.
- Wrote full project documentation: SRS, ER diagram, deployment runbook (including free-tier hosting constraints), and a 40+ case manual test plan covering functional, authorization, and security regression testing.

## Option 3 — One-liner (for a resume summary/skills intro)

Built TaskNova, a full-stack task management SaaS (PHP/MySQL/JS) featuring OTP-based auth, RBAC, AJAX CRUD with live search/filtering, and a Chart.js dashboard — fully documented and deployed to production.
