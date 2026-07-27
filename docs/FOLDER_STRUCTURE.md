# Folder Structure — TaskNova

```
tasknova/
│
├── index.php                     # Public landing page
├── 404.php                       # Friendly error page
├── .htaccess                     # Security headers, blocked file types
│
├── config/
│   ├── db.php                    # PDO connection (env-var driven)
│   └── constants.php             # App-wide constants (mail, uploads, security)
│
├── includes/                     # Shared partials & helpers
│   ├── header.php                # <head> + opening <body>
│   ├── footer.php                # Footer + closing tags + shared JS
│   ├── navbar.php                # Authenticated app navbar (notifications, theme, profile)
│   └── functions.php             # CSRF, sanitization, auth guards, logging, mail, OTP
│
├── auth/                         # Authentication pages (server-rendered forms)
│   ├── register.php
│   ├── verify_otp.php
│   ├── login.php
│   ├── forgot_password.php
│   ├── reset_password.php
│   └── logout.php
│
├── dashboard/
│   └── index.php                 # Stats + Chart.js dashboard
│
├── projects/
│   └── index.php                 # Project cards + create modal
│
├── tasks/
│   └── index.php                 # AJAX-driven task table (search/filter/paginate/CRUD)
│
├── profile/
│   └── index.php                 # Avatar upload, profile edit, password change
│
├── admin/
│   └── index.php                 # Role-gated admin panel (user & role management)
│
├── api/                          # AJAX endpoints — all return JSON (except export_csv.php)
│   ├── resend_otp.php
│   ├── chart_data.php
│   ├── tasks_list.php            # search + filter + pagination
│   ├── task_crud.php             # create / update / delete / get
│   ├── project_crud.php
│   ├── export_csv.php
│   ├── notifications.php
│   ├── admin_users.php
│   └── update_theme.php
│
├── assets/
│   ├── css/style.css             # Design tokens, landing page, app UI, dark mode
│   ├── js/
│   │   ├── main.js               # Theme toggle, notifications polling, toast helper
│   │   ├── dashboard.js          # Chart.js rendering
│   │   ├── tasks.js              # Task AJAX logic
│   │   ├── projects.js           # Project AJAX logic
│   │   └── admin.js              # Admin AJAX logic
│   └── img/
│       ├── favicon.svg
│       └── default-avatar.png
│
├── uploads/                      # User-generated content (PHP execution disabled here)
│   ├── .htaccess
│   ├── avatars/
│   └── attachments/
│
├── database/
│   ├── schema.sql                # Full DB schema (run this first)
│   └── seed_admin.php            # One-time script to create the first admin
│
└── docs/
    ├── SRS.md
    ├── PROJECT_FLOW_AND_ER_DIAGRAM.md
    ├── DEPLOYMENT.md
    ├── TESTING.md
    ├── FOLDER_STRUCTURE.md
    ├── LINKEDIN_POST.md
    └── RESUME_BULLETS.md
```

## Architectural notes

- **No framework, deliberately.** Every page is a plain PHP file that `require`s shared includes. This is intentional: it demonstrates command of the fundamentals (sessions, prepared statements, CSRF, file uploads) without an ORM or router hiding the mechanics — valuable for interviews where you'll be asked "what does this actually do under the hood?"
- **One file, one responsibility.** Page files (`tasks/index.php`) render HTML shells; all data mutation happens in `api/*.php` endpoints called via `fetch()`. This separation is what makes the AJAX search/filter/pagination possible without a page reload.
- **`includes/functions.php` is the security backbone.** CSRF tokens, password strength rules, auth/role guards, and the activity logger all live in one place so behavior is consistent everywhere they're used.
