# Hostinger Production Compatibility Report — `absid.org`

**Audit Date:** 2026-12-18  
**Target Host:** Hostinger Web/Business Hosting (`ssh -p 65002 u986744484@147.93.88.35`)  
**Note:** No production deployment was executed during Audit Phase 02 without authorization.

---

## 1. Compatibility Matrix

| Capability | Requirement | Verified Hostinger Environment | Compatibility Status |
|---|---|---|---|
| **PHP Version** | PHP 8.3+ for Laravel 13 | PHP `8.3.38` default (`/opt/alt/php83`, `php84`, `php85` present); `composer.json` platform-locked to `8.3.38` | Compatible |
| **PHP Extensions** | `pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `bcmath`, `fileinfo`, `gd`, `intl`, `zip`, `curl`, `dom` | All present (plus `imagick`, `opcache`) | Compatible |
| **Database** | MySQL 8+ or compatible MariaDB (`utf8mb4`) | MariaDB `12.3.4`, account-prefixed databases (`u986744484_*`) | Compatible |
| **Composer** | Production install without dev deps | Composer `2.9.8`; `proc_open` disabled → mitigated via `composer install --no-dev --optimize-autoloader --no-scripts` + `php artisan package:discover` | Compatible (mitigated) |
| **Node.js / Vite** | Pre-compiled assets only | No Node.js on server → Vite builds locally (`npm run build`), `public/build` tracked and synced to `public_html/build` by `scripts/deploy.sh` | Compatible |
| **Document Root Isolation** | Laravel code & `.env` outside `public_html` | `/home/u986744484/domains/absid.org/app` + `public_html/index.php` bridge (`deploy/hostinger/index.php`); `/.env` returns HTTP 403 | Compatible |
| **Storage Symlinks** | Public uploads accessible via `/storage` | PHP `symlink()` disabled → mitigated via SSH `ln -sfn` in `scripts/deploy.sh` | Compatible (mitigated) |
| **Queues & Scheduler** | Shared-hosting friendly (no Supervisor) | Database queues + `routes/console.php` short-lived `queue:work --stop-when-empty --max-time=45 --tries=3` with `withoutOverlapping(2)` via Hostinger Cron | Compatible |
| **SSL / HTTPS & Headers** | HTTPS cookies + HSTS + CSP | SSL active on `https://absid.org`; `SESSION_SECURE_COOKIE=true`, `SecurityHeaders` verified | Compatible |
| **Backup & Restore** | Automated off-webroot DB + storage dumps | `scripts/backup.sh` stores gzipped SQL + storage tarballs in `~/backups/absid` (`chmod 700`) | Compatible |

## 2. Optional Cloud / VPS Infrastructure Enhancements (Not Required for Launch)
- Persistent Redis cache/session/queue backend and Supervisor/Laravel Horizon workers.
- Native ClamAV (`clamdscan`) upload malware scanning.
- Automated offsite encrypted backups to S3-compatible object storage.
