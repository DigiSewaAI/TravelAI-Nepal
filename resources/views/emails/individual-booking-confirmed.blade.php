<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="font-family: Arial, sans-serif; background: #f5f5f5; margin: 0; padding: 20px;">
<div style="max-width: 600px; margin: 0 auto; background: #fff; border-radius: 12px; overflow: hidden; box-shadow: 0 2px 10px rgba(0,0,0,0.08);">

    <div style="background: linear-gradient(135deg, #059669, #047857); padding: 30px 20px; text-align: center;">
        <h1 style="color: #fff; margin: 0; font-size: 24px;">✅ Booking Confirmed!</h1>
        <p style="color: #d1fae5; margin: 8px 0 0 0; font-size: 14px;">{{ $provider->name ?? 'TravelAI Nepal' }}</p>
    </div>

    <div style="padding: 30px 25px;">
        <p style="font-size: 15px; color: #333; margin: 0 0 20px 0;">
            Namaste <strong>{{ $booking->client_name }}</strong>,
        </p>
        <p style="font-size: 14px; color: #555; line-height: 1.6; margin: 0 0 20px 0;">
            Great news! <strong>{{ $provider->name ?? 'Your guide' }}</strong> has confirmed your booking.
        </p>

        <div style="background: #ecfdf5; border: 2px solid #059669; border-radius: 12px; padding: 20px; margin: 20px 0;">
            <div style="font-size: 12px; color: #065f46; text-transform: uppercase; font-weight: bold; margin-bottom: 8px;">Booking ID</div>
            <div style="font-size: 24px; font-weight: bold; color: #065f46; letter-spacing: 1px;">{{ $booking->booking_number ?? '#' . $booking->id }}</div>
        </div>

        <table style="width: 100%; border-collapse: collapse; margin: 20px 0;">
            <tr><td style="padding: 8px 0; color: #666; font-size: 13px;">Service</td><td style="padding: 8px 0; color: #111; font-weight: bold; text-align: right; font-size: 13px;">{{ $booking->title }}</td></tr>
            <tr><td style="padding: 8px 0; color: #666; font-size: 13px;">Type</td><td style="padding: 8px 0; color: #111; font-weight: bold; text-align: right; font-size: 13px;">{{ ucfirst($booking->service_type) }}</td></tr>
            <tr><td style="padding: 8px 0; color: #666; font-size: 13px;">Start Date</td><td style="padding: 8px 0; color: #111; font-weight: bold; text-align: right; font-size: 13px;">{{ \Carbon\Carbon::parse($booking->start_date)->format('M d, Y') }}</td></tr>
            <tr><td style="padding: 8px 0; color: #666; font-size: 13px;">Duration</td><td style="padding: 8px 0; color: #111; font-weight: bold; text-align: right; font-size: 13px;">{{ $booking->duration }}</td></tr>
            <tr><td style="padding: 8px 0; color: #666; font-size: 13px;">Persons</td><td style="padding: 8px 0; color: #111; font-weight: bold; text-align: right; font-size: 13px;">{{ $booking->pax }}</td></tr>
            <tr><td style="padding: 8px 0; color: #666; font-size: 13px;">Total Amount</td><td style="padding: 8px 0; color: #059669; font-weight: bold; text-align: right; font-size: 15px;">NPR {{ number_format($booking->amount, 2) }}</td></tr>
        </table>

        <p style="font-size: 14px; color: #555; line-height: 1.6; margin: 20px 0;">
            The guide will be in touch soon to coordinate pickup and any final details. If you have questions, contact them directly.
        </p>

        @if($provider->contact_phone ?? null)
        <div style="text-align: center; margin: 20px 0;">
            <a href="tel:{{ $provider->contact_phone }}" style="display: inline-block; background: #059669; color: #fff; padding: 12px 30px; border-radius: 8px; text-decoration: none; font-weight: bold; font-size: 14px;">
                📞 Call {{ $provider->name }}
            </a>
        </div>
        @endif
    </div>

    <div style="background: #f9fafb; padding: 20px; text-align: center; border-top: 1px solid #e5e7eb;">
        <p style="font-size: 11px; color: #9ca3af; margin: 0;">© {{ date('Y') }} TravelAI Nepal · All rights reserved.</p>
    </div>
</div>
</body>
</html>