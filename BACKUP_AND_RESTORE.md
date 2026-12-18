# Backup and Restore Procedures — `absid-membership-portal`

## 1. Backup Scope

A complete ABSID backup covers three components:
1. **MySQL / MariaDB Database:** All application, membership, payment, endorsement, certificate, CMS, and audit records.
2. **Private & Public Storage:**
   - `storage/app/private/` (applicant documents, payment evidence, welfare documents, authorized signatures/seals)
   - `storage/app/public/` (uploaded CMS images, member directory avatars, public downloadable PDFs)
3. **Environment Configuration:** Encrypted offsite copy of `.env` (stored securely outside Git and outside `public_html`).

> **Retention Security:** Never store SQL dumps or archive backups inside `public_html/`. Store backups in `/home/u986744484/backups/absid/` with `chmod 700` and periodically copy encrypted archives offsite.

---

## 2. Creating a Backup (Hostinger SSH)

```bash
mkdir -p ~/backups/absid && chmod 700 ~/backups/absid
STAMP=$(date +%Y%m%d_%H%M%S)

# 1. Database dump (uses ~/.my.cnf credentials or prompts for password)
mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 \
  -u DB_USERNAME -p DB_NAME | gzip > ~/backups/absid/db_${STAMP}.sql.gz

# 2. Private & public storage archive
tar -czf ~/backups/absid/storage_${STAMP}.tar.gz \
  -C /home/u986744484/domains/absid.org/app storage/app

chmod 600 ~/backups/absid/*_${STAMP}.*
```

### Automated Daily Cron Backup (Hostinger hPanel → Cron Jobs)
Schedule daily at `02:30` UTC (keeping 14 days locally):
```bash
/bin/bash /home/u986744484/domains/absid.org/app/scripts/backup.sh
```
*(Configure `~/.my.cnf` with `chmod 600` containing `[client]` `user` and `password` so credentials never appear in process lists or cron logs.)*

---

## 3. Restoring from Backup

1. **Enable Maintenance Mode:**
   ```bash
   cd /home/u986744484/domains/absid.org/app
   php artisan down --retry=60
   ```
2. **Take a Pre-Restore Snapshot** of the current database before overwriting.
3. **Restore Database:**
   ```bash
   gunzip -c ~/backups/absid/db_YYYYMMDD_HHMMSS.sql.gz | mysql -u DB_USERNAME -p DB_NAME
   ```
4. **Restore Storage Files:**
   ```bash
   tar -xzf ~/backups/absid/storage_YYYYMMDD_HHMMSS.tar.gz \
     -C /home/u986744484/domains/absid.org/app
   ```
5. **Clear & Rebuild Caches and Verify:**
   ```bash
   php artisan optimize:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   php artisan up
   ```
6. **Smoke Test:** Verify homepage, login, public `/verify`, and private file downloads.
