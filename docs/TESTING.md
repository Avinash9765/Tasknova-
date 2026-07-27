# Testing Guide — TaskNova

TaskNova ships without a bundled automated test suite (a deliberate scope decision — see "Suggested next step" below), but here is the full manual test plan used to validate the build, organized by module. Use this as a QA script, and as a PHPUnit / Cypress test plan if you extend the project.

## 1. Authentication

| # | Test Case | Steps | Expected Result |
|---|---|---|---|
| A1 | Register with valid data | Fill form with strong password | Redirects to OTP page, email sent |
| A2 | Register with weak password | Use `abc123` | Inline error: password strength requirements |
| A3 | Register with mismatched confirm | Different password/confirm | Inline error: passwords do not match |
| A4 | Register with existing verified email | Use an already-verified email | Error: account already exists |
| A5 | OTP verify with correct code | Enter the emailed code | Account marked verified, redirect to login |
| A6 | OTP verify with wrong code | Enter random 6 digits | Error: incorrect code |
| A7 | OTP verify with expired code | Wait 10+ minutes | Error: code expired |
| A8 | Resend OTP | Click resend | New email sent, 60s cooldown enforced |
| A9 | Login before verification | Try logging in unverified | Error: please verify your email |
| A10 | Login with wrong password x5 | Fail 5 times | Account temporarily locked |
| A11 | Login success | Correct credentials | Redirect to dashboard, session set |
| A12 | Forgot password flow | Request → OTP → new password | Password updated, can log in with new password |
| A13 | Logout | Click logout | Session destroyed, redirected to login, back-button doesn't restore session |

## 2. Authorization / RBAC

| # | Test Case | Expected Result |
|---|---|---|
| B1 | Member visits `/admin/index.php` directly by URL | 403 Forbidden |
| B2 | Manager/Member tries `api/admin_users.php` via curl/Postman | 403 Forbidden (role check server-side, not just hidden UI) |
| B3 | Admin visits admin panel | Full access, sees all users |
| B4 | User A tries to edit/delete User B's task via crafted POST | Rejected — ownership check in `task_crud.php` |

## 3. Task & Project CRUD (AJAX)

| # | Test Case | Expected Result |
|---|---|---|
| C1 | Create task with all fields | Appears in table immediately without reload |
| C2 | Create task with empty title | Client + server validation rejects it |
| C3 | Edit task | Modal pre-fills correctly, save updates in place |
| C4 | Delete task | Confirmation dialog, row removed, DB row deleted |
| C5 | Upload attachment (valid PDF/image) | Stored under `/uploads/attachments`, random filename |
| C6 | Upload attachment (disallowed type, e.g. `.exe`) | Rejected server-side (MIME check via `finfo`, not just extension) |
| C7 | Create project | Appears as new card with 0% progress |

## 4. Search, Filter, Pagination

| # | Test Case | Expected Result |
|---|---|---|
| D1 | Search by partial title | Table updates via AJAX without reload, debounced (~350ms) |
| D2 | Filter by status + priority + project simultaneously | Combined filters applied server-side (AND logic) |
| D3 | Paginate to page 2+ | Correct rows returned, active page highlighted |
| D4 | Search with no matches | "No tasks match your filters" message shown |
| D5 | Export CSV | Downloads file with correctly filtered/escaped rows |

## 5. Dashboard & Charts

| # | Test Case | Expected Result |
|---|---|---|
| E1 | Status doughnut chart | Matches actual task counts per status |
| E2 | 7-day trend chart | Matches tasks marked "done" per day |
| E3 | Stat cards | Counts match DB (`My tasks`, `Completed`, `Active projects`, `Overdue`) |

## 6. Profile & Settings

| # | Test Case | Expected Result |
|---|---|---|
| F1 | Update name/phone | Persists, reflected in navbar immediately |
| F2 | Upload avatar (valid image) | New avatar shown across app |
| F3 | Change password with wrong current password | Rejected |
| F4 | Change password successfully | Can log in with new password, old password rejected |
| F5 | Toggle dark mode | Persists after logout/login (stored per-user in DB) |

## 7. Security Regression Checks

| # | Test Case | Expected Result |
|---|---|---|
| G1 | Submit any POST form without CSRF token (via curl) | Rejected with 403 / JSON error |
| G2 | Inject `<script>alert(1)</script>` into task title | Rendered as escaped text, not executed (XSS check) |
| G3 | Attempt SQL injection in search box: `' OR 1=1 --` | No extra rows returned — confirms prepared statements are working |
| G4 | Access `/uploads/attachments/xyz.php` after renaming an uploaded file to `.php` | Blocked by `uploads/.htaccess` — file served as `text/plain`, not executed |
| G5 | Inspect session cookie | `HttpOnly` and `SameSite=Lax` flags present |
| G6 | View page source after login | Password hash never appears anywhere in HTML/JSON responses |

## 8. Responsive / Cross-browser

| # | Test Case | Expected Result |
|---|---|---|
| H1 | Landing page at 360px width | Hero visual hides gracefully, nav collapses to hamburger |
| H2 | Task table on mobile | Horizontally scrollable, no layout break |
| H3 | Modals on mobile | Full-width, usable without horizontal scroll |
| H4 | Chrome, Firefox, Safari, Edge | Consistent rendering, no console errors |

---

## Suggested next step: automate this

For a stronger portfolio signal, convert this manual plan into:
- **PHPUnit** tests for `includes/functions.php` (pure functions like `is_strong_password()`, `is_valid_email()` are easy unit-test candidates)
- **Cypress or Playwright** end-to-end tests covering sections A, C, and D above
- A GitHub Actions workflow (`.github/workflows/ci.yml`) that spins up MySQL as a service container, imports `schema.sql`, and runs the PHPUnit suite on every push
