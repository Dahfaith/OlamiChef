<div style="font-family: sans-serif; background: #F4F7F9; padding: 32px 20px; color: #18181B;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; padding: 32px; border-radius: 16px;">
        <p style="font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #F26422; margin: 0 0 8px;">New Booking Enquiry</p>
        <h2 style="margin: 0 0 16px;">{{ $booking->reference_number }} — {{ $booking->full_name }}</h2>
        <p style="font-size: 13px; margin: 4px 0;"><strong>Service:</strong> {{ $booking->service_name }}</p>
        <p style="font-size: 13px; margin: 4px 0;"><strong>Client Email:</strong> {{ $booking->email }}</p>
        <p style="font-size: 13px; margin: 4px 0;"><strong>Phone:</strong> {{ $booking->phone_country_code }} {{ $booking->phone_number }}</p>
        <p style="font-size: 13px; margin: 4px 0;"><strong>Date &amp; Time:</strong> {{ $booking->preferred_date }} at {{ $booking->preferred_time }}</p>
        <p style="font-size: 13px; margin: 4px 0;"><strong>Location:</strong> {{ $booking->event_location }}</p>
        <p style="font-size: 13px; margin: 4px 0;"><strong>Guests:</strong> {{ $booking->guest_count }}</p>
        <div style="margin-top: 20px;">
            <a href="{{ route('admin.bookings.index') }}" style="display: inline-block; background: #F26422; color: #FFFFFF; text-decoration: none; padding: 12px 24px; border-radius: 999px; font-size: 12px; font-weight: bold;">
                Review in Admin Dashboard
            </a>
        </div>
    </div>
</div>
