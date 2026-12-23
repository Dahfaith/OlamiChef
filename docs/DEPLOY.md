# Deploying the redesign, backing up and rolling back

Production runs on Railway (project "successful-solace", environment
"production"): the **OlamiChef** web service and a **Postgres** 18 database.
Railway deploys the `main` branch automatically.

## Before the first redesign deploy

Live code before the redesign: commit `2e276ee` on `main`
(Railway deployment `fd066ea0-bb4b-44fd-983f-0868806903fc`, a redeploy of the same commit after variables changed; the earlier `f411edfe` is removed).

### 1. Back up the database

Never put the backup file in the repository, a cloud-synced folder, a shared
drive or email: it holds guests' contact details and allergies. Keep it on an
encrypted disk and delete it once it is no longer needed.

**Option A: Railway SSH (no network change).** This is how the pre-redesign
backup was made (22/12/2026, kept in `C:\OlamiChef-Backups`, outside the repo).

1. Register an SSH key with Railway: `railway ssh keys add` (it reads keys from
   `~/.ssh`). Remove it afterwards with `railway ssh keys remove`.
2. Dump inside the Postgres service, so `pg_dump` matches the database version,
   in custom format and in a read-only session:

   ```
   railway ssh --service Postgres -- 'PGOPTIONS="-c default_transaction_read_only=on" pg_dump -Fc --no-owner -f /tmp/olami-prod.dump && sha256sum /tmp/olami-prod.dump'
   ```

3. Copy it down, check the checksum matches, then delete the copy on Railway:

   ```
   railway ssh --service Postgres -- 'cat /tmp/olami-prod.dump' > olami-prod-YYYYMMDD.dump
   railway ssh --service Postgres -- 'rm -f /tmp/olami-prod.dump'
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

The old code (`2e276ee`) works on the new database: every new column is
optional and the new tables are simply unused. The one thing it cannot handle
is the new booking status names (New, Contacted, Quoted, Confirmed), so they are
mapped back first. This was rehearsed end to end on a copy of the production
backup (old site pages, booking form, Track, admin sign-in, booking list,
booking page and status change all worked; no booking was lost).

**Exact order:**

1. **Map the statuses back, while the new code is still deployed.** This needs an
   SSH key registered with Railway (`railway ssh keys add`):

   ```
   railway ssh --service OlamiChef
   php artisan migrate:rollback --step=1 --force
   ```

   This undoes only `2026_12_22_000006_booking_statuses`. Bookings untouched
   since the deploy get their exact old status; others get the nearest one
   (New to Pending, Contacted and Quoted to Under Review, Confirmed to Approved),
   each with a note recording the new status. No booking is deleted and no
   email is sent. Do not use a larger `--step`.

2. **Redeploy the old code:** Railway → OlamiChef → Deployments → the deployment
   for commit `2e276ee` (`fd066ea0-…`, or the newest successful one with that commit) → **Redeploy**. Or, keeping history and
   without force-pushing:

   ```
   git checkout main && git pull
   git revert -m 1 <merge-commit>   # the merge of redesign/olami
   git push origin main
   ```

   The old pre-deploy command runs: `migrate` finds nothing to do, and
   `admin:reset-owner-password` sets the owner password back to the
   `ADMIN_PASSWORD` variable. That is why the variable and that command stay
   until the redesign has been live for a while. If you changed your password
   in the new admin, the `ADMIN_PASSWORD` one applies again after a rollback.

   The old code has no `Caddyfile`, so its web server logs every request at
   DEBUG again, and its admin search and Track look-ups put the text in the
   address. While it runs, avoid searching admin for guests' names, emails or
   phone numbers.

3. **Check** the home page, Book, Track and admin sign-in, and that the number of
   bookings in admin is the same as before.

**If step 1 cannot be run** (for example the new code will not start), do step 2
straight away, then run [rollback-statuses.sql](rollback-statuses.sql) on the
database. It does the same as step 1 in one transaction, and was rehearsed too:

```
railway ssh --service Postgres
psql      # then paste the contents of docs/rollback-statuses.sql
```

Until it has run, the old admin shows the new statuses as plain words, its
dashboard does not count them, and saving such a booking on the old admin
would set it to Pending, so leave bookings alone until then.

**Rolling forward again** later is a normal deploy: the status migration runs
again and puts back each booking's new status if nobody changed it on the old site.

**Never** roll back the earlier migrations: they drop the dishes, FAQ and menu
tables. Anything beyond the steps above means restoring the backup, which only
the owner can decide.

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
- Keep the `ADMIN_PASSWORD` variable and the `admin:reset-owner-password` part of
  the pre-deploy command for now: a rollback to the old code needs both (its
  pre-deploy step fails without the variable). Once the redesign has been live
  long enough that a rollback is no longer likely, remove that part of the
  pre-deploy command first, then delete the variable.
