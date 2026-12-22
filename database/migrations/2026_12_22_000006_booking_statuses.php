<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New booking statuses: New, Contacted, Quoted, Confirmed, Completed, Cancelled.
 *
 * up(): old statuses are mapped as agreed, and each booking that changes gets
 * a note saying what its status was.
 *
 * down() is the code-rollback step, so the older site (which only knows
 * pending, under_review, approved, declined, completed, cancelled) can run:
 *  1. bookings untouched since up() go back to the exact status they had;
 *  2. every other booking with a new-only status (including bookings made or
 *     changed after the deploy) is given the nearest old status, with a note
 *     recording the new one.
 * Running up() again (roll forward) puts the bookings from step 2 back to
 * their new status if nobody changed them on the older site meanwhile.
 *
 * Nothing is deleted except these system notes, and no email is sent (this
 * runs on the database only; no mail code is called).
 */
return new class extends Migration
{
    public const MAP = [
        'pending' => 'new',
        'under_review' => 'new',
        'approved' => 'confirmed',
        'declined' => 'cancelled',
    ];

    /** Nearest old status for each status the older site does not know. */
    public const BACK = [
        'new' => 'pending',
        'contacted' => 'under_review',
        'quoted' => 'under_review',
        'confirmed' => 'approved',
    ];

    private const LABELS = [
        'pending' => 'Pending', 'under_review' => 'Under Review', 'approved' => 'Approved', 'declined' => 'Declined',
        'new' => 'New', 'contacted' => 'Contacted', 'quoted' => 'Quoted', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled',
    ];

    public const AUTHOR = 'system (status update)';

    public const ROLLBACK_AUTHOR = 'system (status rollback)';

    public function up(): void
    {
        $now = now();

        // Roll forward: undo an earlier down() where nothing changed since.
        foreach (DB::table('booking_notes')->where('author_email', self::ROLLBACK_AUTHOR)->orderBy('id')->get() as $note) {
            DB::table('bookings')->where('id', $note->booking_id)->where('status', $note->status_change_to)
                ->update(['status' => $note->status_change_from, 'updated_at' => $now]);
        }
        DB::table('booking_notes')->where('author_email', self::ROLLBACK_AUTHOR)->delete();

        foreach (self::MAP as $from => $to) {
            $this->move($from, $to, self::AUTHOR, $now,
                fn () => 'Status renamed from "' . self::LABELS[$from] . '" to "' . self::LABELS[$to] . '" when the booking statuses changed. No email was sent.');
        }
    }

    public function down(): void
    {
        $now = now();

        foreach (DB::table('booking_notes')->where('author_email', self::AUTHOR)->orderBy('id')->get() as $note) {
            DB::table('bookings')->where('id', $note->booking_id)->where('status', $note->status_change_to)
                ->update(['status' => $note->status_change_from, 'updated_at' => $now]);
        }
        DB::table('booking_notes')->where('author_email', self::AUTHOR)->delete();

        foreach (self::BACK as $from => $to) {
            $this->move($from, $to, self::ROLLBACK_AUTHOR, $now,
                fn () => 'Shown as "' . self::LABELS[$to] . '" while the older site runs; the status was "' . self::LABELS[$from] . '". No email was sent.');
        }
    }

    private function move(string $from, string $to, string $author, $now, Closure $text): void
    {
        DB::table('bookings')->where('status', $from)->orderBy('id')->select('id')
            ->chunkById(200, function ($rows) use ($from, $to, $author, $now, $text) {
                $ids = $rows->pluck('id')->all();
                DB::table('booking_notes')->insert(array_map(fn ($id) => [
                    'booking_id' => $id,
                    'author_id' => null,
                    'author_email' => $author,
                    'note' => $text(),
                    'status_change_from' => $from,
                    'status_change_to' => $to,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $ids));
                DB::table('bookings')->whereIn('id', $ids)->where('status', $from)->update(['status' => $to, 'updated_at' => $now]);
            });
    }
};
