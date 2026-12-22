<div style="font-family: Georgia, serif; background: #F4F7F9; padding: 32px 20px; color: #18181B;">
    <div style="max-width: 600px; margin: 0 auto; background: #FFFFFF; border: 1px solid #E2E8F0; padding: 32px; border-radius: 16px;">
        <p style="font-family: sans-serif; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #F26422; margin: 0 0 8px;">Olami Chef Collective</p>
        <h1 style="font-size: 24px; margin: 0 0 16px;">Your Culinary Enquiry Has Been Received</h1>
        <p style="font-family: sans-serif; font-size: 14px; line-height: 1.6;">Dear {{ $booking->full_name }},</p>
        <p style="font-family: sans-serif; font-size: 14px; line-height: 1.6;">
            Thank you for reaching out to Olami Chef Collective. We have received your booking enquiry and our team is personally reviewing your requirements.
        </p>
        <div style="background: #F4F7F9; border-left: 4px solid #F26422; padding: 16px; margin: 20px 0; font-family: sans-serif; font-size: 13px;">
            <p style="margin: 0 0 6px;"><strong>Reference Number:</strong> {{ $booking->reference_number }}</p>
            <p style="margin: 0 0 6px;"><strong>Experience:</strong> {{ $booking->service_name }}</p>
            @foreach (collect(\App\Support\BookingForm::bookingSummary($booking, contact: false))->only([2, 3])->flatten(1) as [$label, $value])
            <p style="margin: 0 0 6px;"><strong>{{ $label }}:</strong> {{ $value }}</p>
            @endforeach
            <p style="margin: 0 0 6px;"><strong>Location:</strong> {{ $booking->event_location }}</p>
        </div>
        <p style="font-family: sans-serif; font-size: 12px; color: #64748B;">
            <strong>Please note:</strong> This acknowledgement confirms receipt of your enquiry only and does not constitute a confirmed reservation. All bookings are subject to manual owner review and formal approval.
        </p>
    </div>
</div>
