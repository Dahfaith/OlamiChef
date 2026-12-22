# Deploying the redesign, backing up and rolling back

Production runs on Railway (project "successful-solace", environment
"production"): the **OlamiChef** web service and a **Postgres** 18 database.
Railway deploys the `main` branch automatically.

## Before the first redesign deploy

Live code before the redesign: commit `2e276ee` on `main`
(Railway deployment `f411edfe-f7e9-464b-9b37-85c0713f9fab`).

### 1. Back up the database

The database has no public address and no SSH key is registered, so a backup
needs one of these, done by the account owner. Never put the backup file in
the repository, a shared drive or email: it holds guests' contact details and
allergies. Keep it on an encrypted disk and delete it once it is no longer needed.

**Option A: Railway SSH (no network change).**

1. Install the PostgreSQL 18 client tools locally (for `pg_restore`), from
   https://www.postgresql.org/download/.
2. Register your SSH key with Railway: `railway ssh keys add`.
3. From the project folder, dump the database as plain SQL to your machine:

   ```
   railway ssh --service Postgres -- "pg_dump --no-owner --no-privileges -U \$PGUSER -d \$PGDATABASE" > olami-prod-YYYY-MM-DD.sql
   ```

4. Check it is complete and readable (next section).

**Option B: a temporary TCP proxy.**

1. Railway → Postgres → Settings → Networking → **Enable TCP Proxy**. Railway
   adds a `DATABASE_PUBLIC_URL` variable to the Postgres service.
2. Copy that URL from Postgres → Variables (never paste it into chat or a file in the repo).
3. `pg_dump --format=custom --no-owner --no-privileges "<DATABASE_PUBLIC_URL>" -f olami-prod-YYYY-MM-DD.dump`
4. Check it (next section), then **remove the TCP proxy** again.

**Option C: Railway's own backups**, if your plan shows a *Backups* tab on the
Postgres service: Backups → Create backup, and wait until it shows as complete.
This is a copy of the whole volume, restorable only inside Railway.

### 2. Check the backup is complete and readable

- Plain SQL (Option A): the file ends with `-- PostgreSQL database dump complete`, and
  `grep -c "^COPY public\." olami-prod-YYYY-MM-DD.sql` lists every table
  (bookings, booking_notes, users, admin_users, services, chefs, gallery, …).
- Custom format (Option B): `pg_restore --list olami-prod-YYYY-MM-DD.dump` lists the
  tables without errors.
- Restore it into a throwaway local database and count bookings:
  `createdb olami_check && psql olami_check < olami-prod-YYYY-MM-DD.sql`
  (or `pg_restore -d olami_check file.dump`), then
  `psql olami_check -c "select count(*), max(created_at) from bookings"`.
  Write the count down: after the deploy the live count must match.

## Deploy

1. `git push origin redesign/olami`
2. Merge into `main` without force-pushing:
   `git checkout main && git pull && git merge --no-ff redesign/olami && git push origin main`
3. Railway builds and runs the pre-deploy step (`php artisan migrate --force`, then
   the seed check, which does nothing while an admin exists). Watch the build and deploy logs:
   `railway logs --service OlamiChef --build <deployment>` and `railway logs --service OlamiChef`.
4. The migrations only add columns and tables and rename statuses (each renamed
   booking gets a note). They never delete rows. `migrate:fresh`, `db:wipe` and
   re-seeding are never used.

## Roll back

If pages error, bookings fail or data is missing, roll the **code** back at once.
Do **not** restore the database without the owner agreeing: a restore would erase
any booking made since the backup.

**Fastest (Railway):** Railway → OlamiChef → Deployments → the deployment for
commit `2e276ee` (`f411edfe-…`) → **Redeploy**. The old code runs on the new
database: the added columns are ignored, and bookings show their new status
names (new, confirmed, cancelled…) as plain words.

**In git (keeps history, no force-push):**

```
git checkout main && git pull
git revert -m 1 <merge-commit>   # the merge of redesign/olami
git push origin main             # Railway deploys the reverted code
```

**Database, only if the owner agrees:** the two Stage 5 migrations can be undone
with `php artisan migrate:rollback --step=2` (statuses go back to their old names
where nobody has changed them since, and the system notes are removed). Earlier
stages' rollbacks drop the dishes, FAQ and menu tables, so don't go further than
that without restoring from the backup.

## Admin passwords

- Deploys never change passwords: the old `admin:reset-owner-password` step in
  Railway's pre-deploy command now does nothing. It can be removed from
  Railway → OlamiChef → Settings → Deploy → Pre-deploy command at any time.
- To set a password, either sign in and use **Settings → Change your password**
  (this signs out every other session), or run on the server:

  ```
  railway ssh --service OlamiChef
  php artisan admin:list
  php artisan admin:set-password you@example.com
  ```

  The password is typed as hidden input, twice. It is never shown, logged or
  stored in shell history. Other sessions of that account are signed out.
- Once you have set your own password, delete the `ADMIN_PASSWORD` variable from
  the OlamiChef service: nothing uses it any more.
