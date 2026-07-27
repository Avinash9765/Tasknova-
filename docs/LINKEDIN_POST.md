# LinkedIn Project Description

## Option 1 — Short announcement post

🚀 Just shipped TaskNova — a full-stack team task & project management app I built from scratch.

Stack: HTML5, CSS3, Bootstrap 5, vanilla JavaScript, AJAX, PHP 8, MySQL — no frameworks hiding the fundamentals.

A few things I focused on getting right, not just "working":
🔐 Email OTP verification + brute-force login protection
🛡️ Role-based access control enforced server-side, not just hidden buttons
⚡ AJAX-driven search, filtering, and pagination — zero page reloads
📊 A live Chart.js dashboard backed by real endpoints
🌗 Dark mode, CSV export, file uploads with MIME validation, CSRF protection on every mutation

It's fully documented (SRS, ER diagram, deployment guide, manual test plan) and deploys cleanly to shared hosting or a standard LAMP stack.

Code: [GitHub link]
Docs: [link to docs/ folder]

#webdevelopment #php #mysql #javascript #fullstackdeveloper #softwareengineering

---

## Option 2 — Longer, reflective post

Over the past few weeks I built TaskNova, a team task & project management SaaS, as a capstone to sharpen my full-stack fundamentals — no frameworks, no shortcuts.

The goal wasn't to reach for a framework and get a CRUD app running in an afternoon. It was to sit with the fundamentals long enough to get them right: prepared statements on every query, CSRF tokens on every state-changing request, passwords hashed with bcrypt, file uploads validated by real MIME type rather than trusting the file extension, and role checks enforced on the server — not just hidden in the UI.

On the frontend, everything dynamic — task search, filtering, pagination, CRUD, notifications — runs through the Fetch API against small, single-responsibility PHP endpoints that return JSON. No page reloads for any of it.

What I'd call out if you're reviewing the code:
→ `includes/functions.php` — the security backbone: CSRF, auth guards, OTP generation, activity logging
→ `api/tasks_list.php` — server-side search + filter + pagination, not a client-side array filter pretending to scale
→ `uploads/.htaccess` — PHP execution disabled in the upload directory, a detail that's easy to skip and expensive to skip

Full documentation — SRS, ER diagram, deployment guide (including InfinityFree specifics), and a manual test plan covering auth, RBAC, and security regressions — is in the repo.

Would genuinely welcome a code review from anyone who has a minute. 🙏

Repo: [GitHub link]

#softwareengineering #php #mysql #webdevelopment #buildinpublic
