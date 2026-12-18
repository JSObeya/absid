#!/usr/bin/env bash
set -euo pipefail

APP_DIR="/home/u986744484/domains/absid.org/app"
BACKUP_DIR="/home/u986744484/backups/absid"
RETENTION_DAYS=14
STAMP="$(date -u +%Y%m%d_%H%M%S)"

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

# Reads DB_DATABASE from .env; credentials should be placed in ~/.my.cnf (chmod 600)
DB_NAME="$(grep -E '^DB_DATABASE=' "$APP_DIR/.env" | cut -d '=' -f2- | tr -d '"' | tr -d "'")"

mysqldump --single-transaction --routines --triggers --default-character-set=utf8mb4 "$DB_NAME" \
  | gzip > "$BACKUP_DIR/db_${STAMP}.sql.gz"

tar -czf "$BACKUP_DIR/storage_${STAMP}.tar.gz" -C "$APP_DIR" storage/app

chmod 600 "$BACKUP_DIR/db_${STAMP}.sql.gz" "$BACKUP_DIR/storage_${STAMP}.tar.gz"

find "$BACKUP_DIR" -type f -mtime +"$RETENTION_DAYS" -delete
