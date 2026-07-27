# Software Requirements Specification (SRS)
## TaskNova — Team Task & Project Management SaaS

**Version:** 1.0
**Date:** July 2026
**Author:** [Your Name]

---

## 1. Introduction

### 1.1 Purpose
TaskNova is a lightweight, full-stack project and task management platform built for small teams. This document specifies the functional and non-functional requirements for the system, intended for developers, reviewers, and recruiters evaluating the project.

### 1.2 Scope
TaskNova allows teams to register, verify their identity via email OTP, create projects, assign and track tasks, monitor progress through a live dashboard, and manage users through a role-based admin panel. The system is built with HTML5, CSS3, Bootstrap 5, vanilla JavaScript, AJAX (Fetch API), PHP 8 (procedural, PDO), and MySQL.

### 1.3 Intended Audience
Developers extending the codebase, technical reviewers/recruiters assessing engineering quality, and end users (team members, managers, admins).

### 1.4 Definitions
| Term | Meaning |
|---|---|
| OTP | One-Time Password, a 6-digit code emailed for verification |
| CRUD | Create, Read, Update, Delete |
| RBAC | Role-Based Access Control |
| CSRF | Cross-Site Request Forgery |
| XSS | Cross-Site Scripting |

---

## 2. Overall Description

### 2.1 Product Perspective
TaskNova is a standalone web application, deployable on any LAMP-compatible shared host (including InfinityFree) or a VPS. It follows a classic server-rendered architecture augmented with AJAX for dynamic interactions — no SPA framework, no build step, chosen deliberately to demonstrate strong fundamentals.

### 2.2 User Classes
| Role | Description | Permissions |
|---|---|---|
| **Admin** | Full system owner | Manage all users, roles, view system-wide stats, all manager/member permissions |
| **Manager** | Team/project lead | Create projects, assign tasks to members, view team reports |
| **Member** | Individual contributor | View/update assigned tasks, manage own profile |

### 2.3 Operating Environment
- **Server:** PHP 8.0+, MySQL 5.7+/MariaDB 10.3+, Apache with `mod_rewrite`/`mod_headers`
- **Client:** Any evergreen browser (Chrome, Firefox, Edge, Safari), responsive down to 360px width

### 2.4 Design & Implementation Constraints
- No external PHP frameworks (procedural PHP + PDO) — demonstrates fundamentals without hiding behind an ORM
- No client-side framework — vanilla JS + Fetch API for AJAX
- Must run unmodified on free/shared hosting (InfinityFree) with no shell access beyond a `.sql` import

---

## 3. Functional Requirements

| ID | Requirement | Priority |
|---|---|---|
| FR-1 | Users can register with name, email, password | High |
| FR-2 | System sends a 6-digit OTP by email; account activates only after verification | High |
| FR-3 | Users can log in with email/password; brute-force lockout after 5 failed attempts | High |
| FR-4 | Users can reset a forgotten password via emailed OTP | High |
| FR-5 | Authenticated users see a dashboard with task/project stats and Chart.js visualizations | High |
| FR-6 | Users can create, view, edit, and delete projects | High |
| FR-7 | Users can create, view, edit, and delete tasks within a project, with priority/status/due date/attachment | High |
| FR-8 | Task list supports AJAX live search by title/description | High |
| FR-9 | Task list supports AJAX filtering by status, priority, and project simultaneously | High |
| FR-10 | Task list supports pagination (8 rows/page) | Medium |
| FR-11 | Users can export their task list to CSV | Medium |
| FR-12 | Users receive in-app notifications on key events (task created, welcome message) | Medium |
| FR-13 | Users can update their profile: name, phone, avatar (image upload) | Medium |
| FR-14 | Users can change their password (requires current password) | High |
| FR-15 | Admins can view all users, change roles, and suspend/reactivate accounts | High |
| FR-16 | Users can toggle dark/light mode; preference persists across sessions | Low |
| FR-17 | All destructive actions (delete task, suspend user) require confirmation | Medium |

## 4. Non-Functional Requirements

| ID | Category | Requirement |
|---|---|---|
| NFR-1 | Security | All passwords stored with `bcrypt` via `password_hash()`; never stored/logged in plaintext |
| NFR-2 | Security | All SQL queries use PDO prepared statements — no string-concatenated SQL |
| NFR-3 | Security | All state-changing requests (POST) validated against a CSRF token |
| NFR-4 | Security | All output escaped with `htmlspecialchars()` to prevent stored/reflected XSS |
| NFR-5 | Security | File uploads validated by MIME type (via `finfo`), size-capped, renamed to random filenames, and `/uploads` blocks PHP execution |
| NFR-6 | Security | Session cookies are `HttpOnly`, `SameSite=Lax`, and `Secure` in production |
| NFR-7 | Performance | Task search/filter/pagination handled server-side via indexed queries, not client-side filtering of a full dataset |
| NFR-8 | Usability | Fully responsive from 360px to 1920px+ using Bootstrap 5 grid |
| NFR-9 | Accessibility | Semantic HTML, visible focus states, sufficient color contrast in both themes |
| NFR-10 | SEO | Landing page includes meta description, Open Graph tags, semantic headings |
| NFR-11 | Availability | Deployable on free-tier shared hosting (InfinityFree) with zero code changes beyond `.env`-style config values |
| NFR-12 | Maintainability | Consistent procedural PHP structure, one responsibility per file, no business logic duplicated between pages and AJAX endpoints |

## 5. External Interface Requirements
- **Email:** Outbound transactional email (OTP, password reset) via PHP `mail()` in dev, SMTP (PHPMailer) recommended in production — see `docs/DEPLOYMENT.md`.
- **Chart.js (CDN):** Renders dashboard visualizations from JSON produced by `api/chart_data.php`.
- **Bootstrap 5 / Bootstrap Icons (CDN):** UI framework and iconography.

## 6. Assumptions & Dependencies
- Hosting provider supports PHP 8+, PDO MySQL extension, and `fileinfo` extension.
- Outbound email is permitted by the host (InfinityFree free tier restricts SMTP; see deployment notes for workarounds).

## 7. Future Enhancements (Out of Scope for v1.0)
- Real-time updates via WebSockets instead of polling
- Kanban drag-and-drop board view
- Third-party OAuth login (Google/GitHub)
- Multi-tenant workspaces with billing (Stripe)
