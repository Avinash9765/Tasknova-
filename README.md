<div align="center">

# 🚀 TaskNova
### A full-stack team task & project management SaaS

Built with HTML5 · CSS3 · Bootstrap 5 · Vanilla JavaScript · AJAX · PHP 8 (PDO) · MySQL

[Live Demo](#) · [Documentation](docs/) · [Report a Bug](#)

</div>

---

## Overview

TaskNova is a lightweight project & task management platform for small teams — think a focused, self-hosted alternative to the "basic plan" of tools like Trello or Asana. It was built as a full-stack capstone project to demonstrate production-grade practices in a framework-free PHP/MySQL stack: real prepared statements, CSRF protection, email OTP verification, role-based access control, and an AJAX-driven UI with zero page reloads for core workflows.

## ✨ Features

- 🔐 **Authentication** — registration, login, email OTP verification, forgot/reset password, brute-force lockout
- 🛡️ **Role-based access control** — Admin / Manager / Member, enforced server-side on every request
- 📊 **Live dashboard** — Chart.js status breakdown + 7-day completion trend, backed by real AJAX endpoints
- ✅ **Full task & project CRUD** — create, edit, delete, assign, attach files — all via AJAX, no page reloads
- 🔍 **AJAX search, filter & pagination** — debounced live search, combinable filters, server-side paging
- 📤 **CSV export** — download your filtered task list
- 🔔 **In-app notifications** — polling-based, unread badge counter
- 🌗 **Dark mode** — persisted per-user, respects system aesthetics
- 🧑‍💼 **Admin panel** — manage users, change roles, suspend/reactivate accounts
- 📱 **Fully responsive** — 360px to 4K, built on the Bootstrap 5 grid
- 🖼️ **Profile management** — avatar upload with MIME-type validation, password change

## 🔒 Security highlights

| Practice | Where |
|---|---|
| Password hashing (`bcrypt`) | `includes/functions.php`, all auth flows |
| Prepared statements everywhere | Every query in `api/*.php` and page controllers |
| CSRF tokens on all state-changing requests | `csrf_field()` / `verify_csrf()` in `functions.php` |
| Output escaping (`htmlspecialchars`) | All user-generated content rendered in views |
| MIME-type-verified file uploads | `handle_upload()` in `api/task_crud.php`, `profile/index.php` |
| PHP execution disabled inside `/uploads` | `uploads/.htaccess` |
| Secure session cookies (`HttpOnly`, `SameSite`) | `includes/functions.php` |
| Server-side role checks (not just hidden UI) | `require_role()` guard on every protected page/endpoint |

## 🖼️ Screenshots

> _Add screenshots or a GIF walkthrough here before publishing — recruiters skim visuals first._

## 🏗️ Tech Stack

**Frontend:** HTML5, CSS3 (custom design system, no Bootstrap defaults left unstyled), Bootstrap 5, vanilla JavaScript (Fetch API), Chart.js
**Backend:** PHP 8 (procedural, PDO), no framework — by design, to demonstrate fundamentals
**Database:** MySQL 5.7+ / MariaDB 10.3+
**Deployment:** InfinityFree-compatible; also runs on any standard LAMP/VPS stack

## 📁 Project Structure

See [`docs/FOLDER_STRUCTURE.md`](docs/FOLDER_STRUCTURE.md) for the full annotated layout.

## 🚀 Quick Start (local)

```bash
git clone https://github.com/yourusername/tasknova.git
cd tasknova

# 1. Create the database
mysql -u root -p -e "CREATE DATABASE tasknova"
mysql -u root -p tasknova < database/schema.sql

# 2. Configure environment
export DB_HOST=localhost DB_NAME=tasknova DB_USER=root DB_PASS=""
export APP_URL=http://localhost:8000
export APP_ENV=development

# 3. Seed the first admin account
php database/seed_admin.php

# 4. Serve it
php -S localhost:8000
```

Visit `http://localhost:8000`, register a test account (OTP codes print to your PHP error log in development mode), and explore.

## 📖 Documentation

| Doc | Description |
|---|---|
| [SRS.md](docs/SRS.md) | Full software requirements specification |
| [PROJECT_FLOW_AND_ER_DIAGRAM.md](docs/PROJECT_FLOW_AND_ER_DIAGRAM.md) | User flows, auth sequence, and ER diagram (Mermaid) |
| [FOLDER_STRUCTURE.md](docs/FOLDER_STRUCTURE.md) | Annotated project layout |
| [DEPLOYMENT.md](docs/DEPLOYMENT.md) | InfinityFree + general LAMP deployment guide |
| [TESTING.md](docs/TESTING.md) | Manual test plan covering auth, RBAC, CRUD, security regressions |

## 🗺️ Roadmap

- [ ] Kanban drag-and-drop board view
- [ ] Real-time updates (WebSockets) instead of notification polling
- [ ] OAuth login (Google/GitHub)
- [ ] Automated PHPUnit + Cypress test suite with CI (GitHub Actions)

## 📄 License

MIT — free to use for learning, portfolio, or as a foundation for your own product.

---

<div align="center">Built as a full-stack capstone project.</div>
