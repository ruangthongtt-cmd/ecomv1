# rt-ecom — 100 Baht Shop E-commerce

PHP e-commerce site + admin (XAMPP local / shared hosting production).

## Quick start (local — XAMPP)

1. Clone into `htdocs`:
   ```bash
   git clone https://github.com/phumcj11/rt-ecom.git
   cd rt-ecom
   ```
2. Create database `bahtshop_ecom` in phpMyAdmin and import `database.sql` (+ patch files `database_*.sql` as needed).
3. Copy config files:
   ```bash
   copy config\database.example.php config\database.local.php
   copy config\app.example.php config\app.local.php
   ```
4. Edit `config/database.local.php`:
   ```php
   return [
       'host' => 'localhost',
       'dbname' => 'bahtshop_ecom',
       'username' => 'root',
       'password' => '',
       'charset' => 'utf8mb4',
   ];
   ```
5. Edit `config/app.local.php` for local URL:
   ```php
   return '/rt-ecom';
   ```
6. Open **http://localhost/rt-ecom/**

PHP **>= 8.0** required. Run `php tools/server-check.php` to verify extensions.

## CSS (Tailwind)

Storefront uses pre-built `assets/css/tailwind.css` (not the Tailwind CDN). After changing Tailwind classes in PHP/JS:

```bash
npm install
npm run build:css
```

Commit the updated `assets/css/tailwind.css` before FTP deploy.

## Git workflow

```bash
git pull
# ... develop ...
git add -A
git commit -m "describe change"
git push
```

**Not in Git** (see `.gitignore`):

| File | Purpose |
|------|---------|
| `config/database.local.php` | DB credentials (local vs production differ) |
| `config/app.local.php` | URL base path (`/rt-ecom` local, `/Phum` production) |
| `deploy/deploy.ftp.json` | FTP login (copy from `deploy.ftp.example.json`) |
| `assets/uploads/*` | Images uploaded via admin (keep on server) |

## Deploy to production (FTP)

1. Copy `deploy/deploy.ftp.example.json` → `deploy/deploy.ftp.json` and fill FTP details from hosting panel.
2. On the **server** (once), upload manually via FTP:
   - `config/database.local.php` — production DB user `bahtshop_ecom`
   - `config/app.local.php` — e.g. `return '/Phum';`
   See `deploy/database.server.example.php` for DB template.
3. Deploy code:
   - **WinSCP (sync changed by time):** `powershell -File tools\deploy.ps1` — add `-DryRun` to preview
   - **Git changed only (curl, no WinSCP):** `powershell -File tools\deploy-changed.ps1`
   - **FileZilla (GUI):** `powershell -File tools\open-filezilla.ps1` → *Server → Compare directories*, upload diffs only
4. Do **not overwrite** `assets/uploads/` on the server.

## Database patches

Schema changes are in `database_*.sql` at project root. Run new patches on production DB via phpMyAdmin when you deploy related code.

## Admin

`/admin/` — login with admin account from your database.

## Project structure

| Path | Description |
|------|-------------|
| `admin/` | Back-office |
| `api/` | JSON endpoints |
| `config/` | App + database config |
| `includes/` | Shared PHP |
| `assets/uploads/` | User-uploaded media (not in Git) |
| `cron/` | Scheduled jobs (ERP sync, etc.) |
| `vendor/` | Composer (PhpSpreadsheet) |
