<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Support\Format;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Storage stays as it is (UTC). System timestamps are shown in Johannesburg
 * time; the event date and time a guest typed in are never shifted.
 */
class TimezoneDisplayTest extends TestCase
{
    use RefreshDatabase;

    private function booking(array $overrides = []): Booking
    {
        return Booking::create(array_merge([
            'reference_number' => 'TEST-' . uniqid(),
            'full_name' => 'Test Guest',
            'email' => 'guest@example.test',
            'phone_number' => '000 000 0000',
            'service_name' => 'Private Dining',
            'preferred_date' => '2026-12-31',
            'preferred_time' => '23:30',
            'event_location' => 'Cape Town',
            'guest_count' => 6,
        ], $overrides));
    }

    public function test_storage_timezone_is_unchanged(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
    }

    public function test_created_at_is_shown_in_johannesburg_time(): void
    {
        $booking = $this->booking();
        $booking->forceFill(['created_at' => Carbon::parse('2026-12-22 10:15:00', 'UTC')])->save();

        $this->assertSame('22/12/2026 12:15', Format::dateTime($booking->fresh()->created_at));
    }

    public function test_created_at_rolls_over_to_the_next_day(): void
    {
        $booking = $this->booking();
        $booking->forceFill(['created_at' => Carbon::parse('2026-12-31 23:30:00', 'UTC')])->save();
        $fresh = $booking->fresh();

        // Stored value is untouched.
        $this->assertSame('2026-12-31 23:30:00', $fresh->getRawOriginal('created_at'));
        $this->assertSame('01/01/2027 01:30', Format::dateTime($fresh->created_at));
        $this->assertSame('01/01/2027', Format::date($fresh->created_at));
    }

    public function test_guest_event_date_and_time_are_never_shifted(): void
    {
        $booking = $this->booking(['preferred_date' => '2026-12-31', 'preferred_time' => '23:30'])->fresh();

        $this->assertSame('31/12/2026', Format::eventDate($booking->preferred_date));
        $this->assertSame('Thu 31 Dec 2026', Format::eventDate($booking->preferred_date, long: true));
        $this->assertSame('23:30', Format::eventTime($booking->preferred_time));
    }

    public function test_event_date_is_the_same_whatever_the_php_timezone(): void
    {
        $original = date_default_timezone_get();

        try {
            foreach (['UTC', 'Pacific/Kiritimati', 'Pacific/Pago_Pago', 'Africa/Johannesburg'] as $zone) {
                date_default_timezone_set($zone);
                $this->assertSame('31/12/2026', Format::eventDate('2026-12-31'), $zone);
                $this->assertSame('01/01/2027', Format::eventDate('2027-01-01 00:00:00'), $zone);
                $this->assertSame('31/12/2026', Format::eventDate(Carbon::parse('2026-12-31', $zone)), $zone);
                $this->assertSame('23:30', Format::eventTime('23:30'), $zone);
            }
        } finally {
            date_default_timezone_set($original);
        }
    }

    public function test_existing_free_text_times_display_as_typed(): void
    {
        $this->assertSame('18:30', Format::eventTime('18:30'));
        $this->assertSame('09:00', Format::eventTime('9:00'));
        $this->assertSame('19:00', Format::eventTime('19h00'));
        $this->assertSame('18:30', Format::eventTime('18:30:00'));
        $this->assertSame('Evening', Format::eventTime('Evening'));
        $this->assertSame('7pm', Format::eventTime(' 7pm '));
        $this->assertSame('', Format::eventTime(null));
        $this->assertSame('', Format::eventDate(null));
        $this->assertSame('not a date', Format::eventDate('not a date'));
    }
}
