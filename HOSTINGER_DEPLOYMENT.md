# Hostinger Production Deployment Guide — `absid.org`

## 1. Verified Hostinger Server Capabilities

Verified via SSH (`ssh -p 65002 u986744484@147.93.88.35`):
- **Home Directory:** `/home/u986744484`
- **Domain Root:** `/home/u986744484/domains/absid.org`
- **Public Document Root:** `/home/u986744484/domains/absid.org/public_html`
- **PHP CLI:** `8.3.38` (`/opt/alt/php83/usr/bin/php`, with `php84` and `php85` also available)
- **Composer:** `2.9.8`
- **Git:** `2.43.7`
- **Database:** MariaDB `12.3.4` (`utf8mb4_unicode_ci`)
- **Required Extensions:** `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `bcmath`, `fileinfo`, `gd`, `imagick`, `intl`, `zip`, `curl`, `dom`, `exif` — all present
- **Node.js / npm:** Not installed on Hostinger — frontend Vite assets **must be compiled locally** (`npm run build`) before deployment
- **Disabled PHP Functions:** `system`, `exec`, `shell_exec`, `passthru`, `symlink`, `link`, `proc_open`, `popen`, etc.
  - Because PHP `symlink()` is disabled, **create storage symlinks via SSH `ln -s`** (confirmed working), not `php artisan storage:link`.

---

## 2. Secure Directory Layout (Application Outside `public_html`)

**Never** place the full Laravel repository or `.env` inside `public_html/`. Use this layout:

```text
/home/u986744484/domains/absid.org/
├── app/                     # Git repository (https://github.com/JSObeya/absid.git)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   ├── storage/             # Private documents, logs, caches (outside web root)
│   ├── vendor/
│   └── .env                 # chmod 600, never inside public_html
└── public_html/             # Public web root ONLY
    ├── index.php            # Points to ../app/vendor/autoload.php & ../app/bootstrap/app.php
    ├── .htaccess            # Laravel front-controller & security rules
    ├── build/               # Synced from ../app/public/build (compiled locally with Vite)
    ├── favicon.ico
    ├── robots.txt
    └── storage -> ../app/storage/app/public
```

---

## 3. Initial Deployment Steps (Requires Explicit Approval Before Running on Production)

### Step 1: Create Production Database in Hostinger hPanel
1. Open Hostinger hPanel → **Databases → Management**.
2. Create a MySQL/MariaDB database and user with a strong unique password.
3. Verify PHP version for `absid.org` under **Advanced → PHP Configuration** is set to **PHP 8.3** (or higher).

### Step 2: Clone Repository Outside `public_html`
```bash
ssh -p 65002 u986744484@147.93.88.35
cd /home/u986744484/domains/absid.org
git clone https://github.com/JSObeya/absid.git app
cd app
composer install --no-dev --optimize-autoloader --no-scripts --no-interaction
php artisan package:discover --no-interaction
```

### Step 3: Configure Production Environment
```bash
cp .env.example .env
chmod 600 .env
nano .env
```
Set:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://absid.org`
- `SESSION_SECURE_COOKIE=true`
- `REQUIRE_ADMIN_2FA=true`
- Production `DB_*`, `MAIL_*`, and approved `PAYSTACK_*` credentials.

Generate key, migrate, and seed official (non-demo) production baseline data:
```bash
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan absid:create-super-admin
```

### Step 4: Wire `public_html` Securely to `../app`
```bash
cd /home/u986744484/domains/absid.org
# Back up Hostinger default placeholder
mkdir -p ~/backups/initial_public_html
mv public_html/default.php ~/backups/initial_public_html/ 2>/dev/null || true

# Copy public assets and Hostinger entry files
cp app/deploy/hostinger/index.php public_html/index.php
cp app/public/.htaccess public_html/.htaccess
cp app/public/robots.txt public_html/robots.txt
cp -r app/public/build public_html/build

# Create public storage symlink via shell (PHP symlink() is disabled)
ln -sfn /home/u986744484/domains/absid.org/app/storage/app/public \
        /home/u986744484/domains/absid.org/public_html/storage
```

### Step 5: Optimize Laravel Caches
```bash
cd /home/u986744484/domains/absid.org/app
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Step 6: Configure Hostinger Cron Jobs (Shared-Hosting Queue & Scheduler)
In Hostinger hPanel → **Advanced → Cron Jobs**:
1. **Laravel Scheduler (every minute or every 5 minutes):**
   ```bash
   /opt/alt/php83/usr/bin/php /home/u986744484/domains/absid.org/app/artisan schedule:run >> /dev/null 2>&1
   ```
   The scheduler runs `queue:work --stop-when-empty --max-time=45 --tries=3` with `withoutOverlapping()` so email notifications and background jobs process safely without Supervisor or persistent workers.

---

## 4. Routine Updates (One-Command Local → GitHub → Hostinger Workflow)

### Push & Deploy from Local Windows (Recommended)
Run from `C:\laragon\www\absid-membership-portal`:
```powershell
# Full pipeline: Vite build -> PHPUnit tests -> Git commit & push -> Hostinger deploy + HTTP 200 smoke check
.\scripts\push-and-deploy.ps1 -Message "Describe your change"

# Faster deploy when only docs/views changed (skip tests or Vite build)
.\scripts\push-and-deploy.ps1 -Message "Update copy" -SkipBuild -SkipTests

# Trigger Hostinger pull & deploy only (when commits are already pushed to GitHub)
.\scripts\push-and-deploy.ps1 -DeployOnly
```

### Pull Latest Changes from GitHub to Local Laragon
```powershell
.\scripts\pull.ps1
```

### Run Deploy Directly on Hostinger SSH
```bash
ssh -p 65002 u986744484@147.93.88.35 "bash /home/u986744484/domains/absid.org/app/scripts/deploy.sh main"
```

*(What `scripts/deploy.sh` does automatically: puts the site in maintenance mode with a safety `EXIT` trap, runs `git pull --ff-only`, installs Composer production packages with `--no-scripts` + `package:discover`, runs migrations, syncs `public/build`, `.htaccess`, `robots.txt`, and `index.php` into `public_html`, refreshes the `storage` symlink, rebuilds Laravel caches, brings the site back up, and verifies `https://absid.org/` returns HTTP 200.)*

---

## 5. Optional VPS Enhancements (When Upgrading Beyond Shared Hosting)

If ABSID later migrates to a Hostinger KVM VPS:
- **Redis** for `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, `QUEUE_CONNECTION=redis`.
- **Supervisor** running persistent `php artisan queue:work` processes or **Laravel Horizon**.
- **Document Root:** Point Nginx/Apache directly to `/var/www/absid/public` without needing the `public_html` bridge.
- **ClamAV (`clamdscan`)** hook inside `PrivateFileService` for automated malware scanning on uploads.
- **Automated Offsite Backups** to S3-compatible object storage (e.g., Backblaze B2 / Cloudflare R2).


## 03B local development • 2026-12-21

For a separately authorized release, back up database and private storage first. Rehearse all six additive migrations before serving writes. Build via npm ci and npm run build locally. Sync the complete manifest and dynamic editor chunks. Keep private files outside the document root. Use the existing once-per-minute php artisan schedule:run cron and database queue. Confirm php artisan schedule:list includes cms-publish-due and technical-review-reminders. Never rerun role synchronization on production to install the optional permissions. No production changes have been executed.
