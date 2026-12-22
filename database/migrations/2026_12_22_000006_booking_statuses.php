<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New booking statuses: New, Contacted, Quoted, Confirmed, Completed, Cancelled.
 *
 * Old statuses are mapped as agreed, and each booking that changes gets a
 * note saying what its status was. Nothing is deleted and no email is sent
 * (this runs on the database only; no mail code is called).
 *
 * down() puts each booking back to the status its note recorded, but only
 * if the status has not been changed by hand since, then removes those notes.
 */
return new class extends Migration
{
    public const MAP = [
        'pending' => 'new',
        'under_review' => 'new',
        'approved' => 'confirmed',
        'declined' => 'cancelled',
    ];

    private const LABELS = [
        'pending' => 'Pending', 'under_review' => 'Under Review', 'approved' => 'Approved', 'declined' => 'Declined',
        'new' => 'New', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled',
    ];

    public const AUTHOR = 'system (status update)';

    public function up(): void
    {
        $now = now();

        foreach (self::MAP as $from => $to) {
            DB::table('bookings')->where('status', $from)->orderBy('id')->select('id')
                ->chunkById(200, function ($rows) use ($from, $to, $now) {
                    $ids = $rows->pluck('id')->all();
                    DB::table('booking_notes')->insert(array_map(fn ($id) => [
                        'booking_id' => $id,
                        'author_id' => null,
                        'author_email' => self::AUTHOR,
                        'note' => 'Status renamed from "' . self::LABELS[$from] . '" to "' . self::LABELS[$to] . '" when the booking statuses changed. No email was sent.',
                        'status_change_from' => $from,
                        'status_change_to' => $to,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ], $ids));
                    DB::table('bookings')->whereIn('id', $ids)->where('status', $from)->update(['status' => $to, 'updated_at' => $now]);
                });
        }
    }

    public function down(): void
    {
        $notes = DB::table('booking_notes')->where('author_email', self::AUTHOR)->get();

        foreach ($notes as $note) {
            DB::table('bookings')->where('id', $note->booking_id)->where('status', $note->status_change_to)
                ->update(['status' => $note->status_change_from]);
        }

        DB::table('booking_notes')->where('author_email', self::AUTHOR)->delete();
    }
};
