# Deployment Guide — TaskNova

## Option A: InfinityFree (free shared hosting)

1. **Create your account & hosting**
   - Sign up at infinityfree.net, create a new hosting account, note your subdomain (e.g. `tasknova.rf.gd`) or connect a custom domain.

2. **Create the database**
   - In the InfinityFree control panel, go to **MySQL Databases** → create a database (e.g. `epiz_123_tasknova`) and note the generated username/password/host (usually `sqlXXX.infinityfree.com`).

3. **Import the schema**
   - Open **phpMyAdmin** from the control panel → select your database → **Import** → upload `database/schema.sql` → Go.

4. **Upload the code**
   - Via the **File Manager** or an FTP client (FileZilla), upload the entire contents of the `tasknova/` folder into `htdocs/` (or `htdocs/tasknova/` if you want it in a subfolder — just make sure `APP_URL` below matches).

5. **Configure environment values (one file, keeps secrets out of Git)**
   - InfinityFree doesn't support custom environment variables in the free tier. Instead of editing `db.php` (which risks committing your password to GitHub), copy the template to a **git-ignored** config file and fill it in:
     - Copy `config/config.local.php.example` → `config/config.local.php`
     - Edit it with your real values:
       ```php
       putenv('DB_HOST=sqlXXX.infinityfree.com');
       putenv('DB_NAME=epiz_XXXXXXX_tasknova');
       putenv('DB_USER=epiz_XXXXXXX');
       putenv('DB_PASS=your-db-password');
       putenv('APP_URL=https://yoursubdomain.infinityfreeapp.com'); // add /tasknova if in a subfolder
       putenv('APP_ENV=production');
       ```
   - `config/db.php` and `config/constants.php` auto-load this file if present. Because it's in `.gitignore`, your password never gets pushed.

6. **Email delivery**
   - InfinityFree blocks the built-in PHP `mail()` function on outbound port 25/587 in most cases. For working OTP emails in production, swap `send_email()` in `includes/functions.php` for **PHPMailer** using a free SMTP relay (Brevo/Sendinblue, Mailtrap for testing, or Gmail SMTP with an app password). PHPMailer can be dropped in via Composer or the single-file version — no other code changes are needed since all mail goes through the one `send_email()` function.

7. **Seed the first admin**
   - InfinityFree free tier has no SSH/CLI access, so run the seed script once via browser: visit `https://yourdomain/tasknova/database/seed_admin.php`, confirm the output, then **delete that file** from the server immediately (or password-protect the `database/` folder via `.htaccess`).

8. **Verify**
   - Visit your domain, register a test account, confirm the OTP email arrives (check spam), verify, log in, and confirm the dashboard, task CRUD, and admin panel all work.

---

## Option B: Any standard LAMP/VPS host (recommended for production)

1. **Requirements:** PHP 8.0+, MySQL 5.7+/MariaDB, Apache (or Nginx with a PHP-FPM equivalent config) with `mod_headers` and `mod_rewrite`.
2. **Clone the repo:**
   ```bash
   git clone https://github.com/yourusername/tasknova.git
   cd tasknova
   ```
3. **Set environment variables** (preferred over editing config files directly):
   ```bash
   export DB_HOST=localhost
   export DB_NAME=tasknova
   export DB_USER=tasknova_user
   export DB_PASS='strong-password-here'
   export APP_URL=https://yourdomain.com
   export APP_ENV=production
   export SMTP_HOST=smtp.yourprovider.com
   export SMTP_USER=you@yourdomain.com
   export SMTP_PASS='smtp-password'
   ```
   Or place them in your web server's vhost config / `.htaccess` `SetEnv` directives.
4. **Import the schema:**
   ```bash
   mysql -u tasknova_user -p tasknova < database/schema.sql
   ```
5. **Seed the admin account:**
   ```bash
   php database/seed_admin.php
   ```
6. **Set folder permissions:**
   ```bash
   chmod -R 755 uploads/
   chown -R www-data:www-data uploads/
   ```
7. **Enable HTTPS** (Let's Encrypt via Certbot) and uncomment the HTTPS redirect block in `.htaccess`.
8. **Point your document root** at the `tasknova/` folder (or a symlink to it).

---

## Post-Deployment Checklist

- [ ] `APP_ENV` is set to `production` (disables verbose PHP errors)
- [ ] `database/seed_admin.php` deleted or blocked after first run
- [ ] Default admin password changed immediately after first login
- [ ] HTTPS enabled and enforced
- [ ] `uploads/.htaccess` present (blocks script execution in upload folder)
- [ ] SMTP credentials configured and a test OTP email received
- [ ] `.git` folder NOT uploaded to the public web root (if deploying via FTP/zip rather than `git clone`)

## GitHub-Ready Checklist

- [ ] `config/db.php` and `constants.php` use `getenv()`, not hardcoded secrets — safe to commit
- [ ] Add a `.gitignore` excluding `uploads/avatars/*` and `uploads/attachments/*` (keep `.gitkeep` placeholders)
- [ ] `README.md` at repo root with setup instructions (see `docs/` → copy to root as `README.md`)
- [ ] `database/schema.sql` included so reviewers can spin up the DB in one command
