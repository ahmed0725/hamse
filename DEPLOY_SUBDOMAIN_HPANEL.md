# Deploy to Hostinger hPanel Subdomain

## 1) Create subdomain in hPanel
- Log in to Hostinger hPanel.
- Open **Domains** -> **Subdomains**.
- Create subdomain (example: `pos.yourdomain.com`).
- Set document root to a dedicated folder (example: `public_html/pos`).

## 2) Create MySQL database
- Open **Databases** -> **MySQL Databases**.
- Create:
  - Database name
  - Database user
  - Database password
- Save these 4 values:
  - `DB_HOST` (usually `localhost` on Hostinger)
  - `DB_NAME`
  - `DB_USER`
  - `DB_PASS`

## 3) Upload project files
- Open **Files** -> **File Manager**.
- Go to your subdomain document root (example: `public_html/pos`).
- Upload all project files/folders from this repo.
- Do not upload local-only junk files.

## 4) Set production DB config
- Open `config/config.php`.
- Replace defaults with your Hostinger values OR set environment variables.

Recommended direct values if env vars are not configured:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_db_name');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
```

Optional timezone:

```php
date_default_timezone_set('Asia/Jakarta');
```

## 5) Import database schema
- In hPanel, open **phpMyAdmin** for your new DB.
- Import `schema.sql` from this project.
- If you already have production data, import your backup instead.

## 6) Permissions
- Ensure folders are writable when needed:
  - `uploads/` should be writable by PHP.
- Typical safe permissions:
  - Folders: `755`
  - Files: `644`

## 7) Build CSS (if needed)
- If `assets/tailwind.css` is already uploaded, you can skip build.
- If you changed Tailwind source and need a fresh build:
  - Build locally with `npm run build:css`
  - Upload generated `assets/tailwind.css`.

## 8) SSL + domain checks
- In hPanel, enable SSL for subdomain.
- Force HTTPS from hPanel if desired.

## 9) First run checks
- Visit:
  - `https://your-subdomain/login.php`
- Log in with admin.
- Confirm:
  - Dashboard loads
  - Create/edit sales works
  - Create/edit purchases works
  - Reports tabs load
  - Export buttons work

## 10) Post-deploy hardening
- Change default admin password immediately.
- Keep `schema.sql` and `smoke_check.php` inaccessible (already blocked by `.htaccess`).
- Keep regular DB backups.
