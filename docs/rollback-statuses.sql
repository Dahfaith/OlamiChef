-- Fallback for a code rollback when the new code cannot run
-- `php artisan migrate:rollback --step=1` (see docs/DEPLOY.md, "Roll back").
-- Does exactly what that migration's down() does, in one transaction:
--   1. bookings untouched since the deploy get back their exact old status;
--   2. every other booking with a status the older site does not know gets
--      the nearest old one, with a note recording the new status;
--   3. the migration is marked as not run, so the next deploy of the new code
--      maps the statuses forward again.
-- Deletes no booking. Sends no email. Safe to run twice.

BEGIN;

UPDATE bookings b
SET status = n.status_change_from, updated_at = now()
FROM booking_notes n
WHERE n.author_email = 'system (status update)'
  AND n.booking_id = b.id
  AND b.status = n.status_change_to;

DELETE FROM booking_notes WHERE author_email = 'system (status update)';

INSERT INTO booking_notes (booking_id, author_id, author_email, note, status_change_from, status_change_to, created_at, updated_at)
SELECT id, NULL, 'system (status rollback)',
       'Shown as "' || CASE status WHEN 'new' THEN 'Pending' WHEN 'confirmed' THEN 'Approved' ELSE 'Under Review' END
       || '" while the older site runs; the status was "' || initcap(status) || '". No email was sent.',
       status,
       CASE status WHEN 'new' THEN 'pending' WHEN 'confirmed' THEN 'approved' ELSE 'under_review' END,
       now(), now()
FROM bookings
WHERE status IN ('new', 'contacted', 'quoted', 'confirmed');

UPDATE bookings
SET status = CASE status WHEN 'new' THEN 'pending' WHEN 'confirmed' THEN 'approved' ELSE 'under_review' END,
    updated_at = now()
WHERE status IN ('new', 'contacted', 'quoted', 'confirmed');

DELETE FROM migrations WHERE migration = '2026_12_22_000006_booking_statuses';

COMMIT;

SELECT status, count(*) FROM bookings GROUP BY status ORDER BY status;
