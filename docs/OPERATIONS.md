# DFMS Operations Runbook

Operational procedures for the Dairy Farm Management System (DFMS). Keep this
file with the deployment so on-call staff can recover the service without
reading the codebase.

## 1. Runtime requirements

- PHP 8.2+ with `intl`, `mbstring`, `json`, `mysqlnd`, `curl`
- MySQL 8 or MariaDB (InnoDB, `utf8mb4`)
- Web server document root pointed at `public/` (never the repository root)
- HTTPS certificate in staging and production
- Writable directories: `writable/` only (logs, cache, sessions, uploads)

## 2. Configuration

Set these in `.env` (never commit it):

| Key | Purpose |
| --- | --- |
| `app.baseURL` | Public base URL, including the subdirectory (e.g. `https://farm.example.com/dfms/`) |
| `app.apiSecret` | HMAC secret used to sign API bearer tokens (the web installer generates it); rotate only with a planned re-login |
| `database.*` | MySQL host, database, user and password |
| `encryption.key` | Stable key for encrypted values and license credentials |
| `LICENSE_*` | License server and product credentials (see `LICENSE_ACTIVATION.md`) |

Use a least-privilege database user: `SELECT, INSERT, UPDATE, DELETE` on the
application schema plus migration DDL only during deploys.

## 3. Deploy checklist

1. Back up the database and `writable/uploads` (section 4).
2. Put the site in maintenance (stop cron/scheduler first).
3. Deploy code; keep `.env` and `writable/` from the previous release.
4. `php spark migrate` (never `migrate:refresh` in production).
5. Warm caches if used: `php spark cache:clear`.
6. Run the smoke checks in section 7.
7. Re-enable cron/scheduler and take the site out of maintenance.

## 4. Backup and restore

### 4.1 Database backup

```bash
mysqldump --single-transaction --routines --triggers \
  --default-character-set=utf8mb4 \
  -h 127.0.0.1 -u <user> -p <database> \
  | gzip > /backups/dfms-$(date +%F-%H%M).sql.gz
```

- Run at least daily; retain 30 daily, 12 weekly and 12 monthly copies.
- `--single-transaction` keeps InnoDB consistent without locking.
- Copy backups off the application host (object storage or another server).

### 4.2 Uploads backup

```bash
tar -czf /backups/dfms-uploads-$(date +%F).tar.gz -C /var/www/html/dfms writable/uploads
```

### 4.3 Restore drill (quarterly)

```bash
# 1. Restore into a scratch database first.
mysql -h 127.0.0.1 -u <user> -p -e "CREATE DATABASE dfms_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
gunzip -c /backups/dfms-YYYY-MM-DD.sql.gz | mysql -h 127.0.0.1 -u <user> -p dfms_restore

# 2. Point a staging .env at dfms_restore and start the app.
# 3. Verify login, dashboard totals, a posted journal and the trial balance.
# 4. Only then promote by renaming databases during a maintenance window.
```

Record the date, backup file, restore duration and verifier in the operations
log. A backup that has not been restored is not a verified backup.

## 5. Scheduled jobs

Register in cron (server timezone should match `appTimezone`):

```cron
*/15 * * * * cd /var/www/html/dfms && php spark dfms:reminders >/dev/null 2>&1
30 1 * * *   cd /var/www/html/dfms && php spark dfms:reminders --force >> writable/logs/reminders.log 2>&1
```

`dfms:reminders` creates one aggregated notification per farm and day for:

- inventory products at or below reorder level
- batches with stock expiring inside the look-ahead window
- posted/partial customer invoices past their due date
- vaccinations due for active animals
- active IoT devices that have not reported within the offline window

Options: `--farm <id>`, `--days <n>` (default 7), `--offline-minutes <n>`
(default 120), `--force` (ignore the daily dedupe). The daily `--force` run
re-sends the current state even if an earlier run already notified.

Add database backup and backup-verification cron entries alongside these, and
alert if `dfms:reminders` exits non-zero.

## 6. Monitoring

Watch the following and alert on sustained thresholds:

- Application error log: `writable/logs/log-YYYY-MM-DD.log`
- Web server 5xx rate and response time (p95)
- MySQL slow query log, connections and disk growth
- Disk usage for `writable/uploads` and `/backups`
- Failed login rate (`audit_logs.action = 'login_failed'`) and API 401/403 rate
- IoT heartbeat: open `reminder.iot_offline` notifications and
  `iot_devices.last_seen_at` staleness
- License status page `/license/status`

## 7. Smoke checks after deploy

1. `GET /login` returns 200; log in as a non-admin user.
2. Dashboard loads with the correct farm and no SQL errors.
3. Create a draft journal, post it, reverse it; confirm both appear on the
   trial balance and the original is immutable.
4. Generate and post a payroll run for an open period.
5. `POST /api/v1/iot/ingest` with a test device secret; re-send the same
   payload and confirm it is treated as a duplicate.
6. Open `/finance/reconciliations` and `/iot/devices`; register a device and
   confirm the secret is shown exactly once.
7. Confirm a second farm, if present, shows none of the first farm's records.

## 8. Security checklist

- `CI_ENVIRONMENT = production`; debug toolbar and detailed errors disabled
- HTTPS enforced; HSTS and the standard secure headers enabled
- `.env`, `vendor/`, `writable/` and `app/` not web-accessible
- API tokens signed with `app.apiSecret`; rotate on suspected compromise
- IoT device secrets are stored hashed and shown once; rotate from the device
  screen when a secret may have leaked
- Farm scope comes from the authenticated user's memberships, never from a
  client-supplied `farm_id`
- Posted journals and reconciled statements are immutable (reversal-only)
- Review `admin/audit-logs` for privileged changes and failed logins
