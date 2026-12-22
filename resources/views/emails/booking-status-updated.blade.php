<div style="font-family: Georgia, serif; background: #F4F7F9; padding: 32px 20px; color: #18181B;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; padding: 32px; border-radius: 16px;">
        <p style="font-family: sans-serif; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #F26422; margin: 0 0 8px;">Olami Chef Collective</p>
        <h1 style="font-size: 22px; margin: 0 0 16px;">Booking Status Update</h1>
        <p style="font-family: sans-serif; font-size: 14px; line-height: 1.6;">Dear {{ $booking->full_name }},</p>
        <p style="font-family: sans-serif; font-size: 14px; line-height: 1.6;">
            Your culinary enquiry <strong>{{ $booking->reference_number }}</strong> for <strong>{{ $booking->service_name }}</strong> on <strong>{{ $booking->preferred_date }}</strong> has been updated to:
            <strong>{{ \App\Models\Booking::STATUSES[$booking->status] ?? ucfirst($booking->status) }}</strong>.
        </p>
        <p style="font-family: sans-serif; font-size: 13px; color: #64748B;">Our concierge will be in touch with any further arrangements.</p>
    </div>
</div>
