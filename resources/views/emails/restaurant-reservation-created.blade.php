<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Reservation Received</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:40px 20px">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:16px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.06)">
                
                <!-- Header -->
                <tr>
                    <td style="background:linear-gradient(135deg,#2563eb 0%,#1e40af 100%);padding:40px 40px 30px;text-align:center">
                        <h1 style="margin:0;color:#ffffff;font-size:26px;font-weight:800;letter-spacing:-0.5px">
                            🍽️ Reservation Received
                        </h1>
                        <p style="margin:8px 0 0;color:#dbeafe;font-size:14px">
                            Thank you for your reservation request
                        </p>
                    </td>
                </tr>

                <!-- Body -->
                <tr>
                    <td style="padding:40px">
                        <p style="margin:0 0 16px;font-size:16px;color:#111827">
                            Hi <strong>{{ $reservation->customer_name }}</strong>,
                        </p>
                        <p style="margin:0 0 24px;font-size:14px;color:#4b5563;line-height:1.6">
                            Your table reservation has been received. The restaurant will confirm shortly.
                        </p>

                        <!-- Details Card -->
                        <table width="100%" cellpadding="0" cellspacing="0" style="background:#f9fafb;border:1px solid #e5e7eb;border-radius:12px;padding:24px;margin-bottom:24px">
                            <tr>
                                <td style="padding:8px 0;font-size:13px;color:#6b7280;width:40%">Restaurant</td>
                                <td style="padding:8px 0;font-size:14px;color:#111827;font-weight:600">
                                    {{ optional($reservation->provider)->name ?? 'Restaurant' }}
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;font-size:13px;color:#6b7280">Date</td>
                                <td style="padding:8px 0;font-size:14px;color:#111827;font-weight:600">
                                    {{ \Carbon\Carbon::parse($reservation->reservation_date)->format('l, F j, Y') }}
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;font-size:13px;color:#6b7280">Time</td>
                                <td style="padding:8px 0;font-size:14px;color:#111827;font-weight:600">
                                    {{ $reservation->reservation_time }}
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:8px 0;font-size:13px;color:#6b7280">Guests</td>
                                <td style="padding:8px 0;font-size:14px;color:#111827;font-weight:600">
                                    {{ $reservation->guests }} {{ $reservation->guests == 1 ? 'guest' : 'guests' }}
                                </td>
                            </tr>
                            @if($reservation->special_requests)
                            <tr>
                                <td style="padding:8px 0;font-size:13px;color:#6b7280">Special Requests</td>
                                <td style="padding:8px 0;font-size:14px;color:#111827;font-weight:600">
                                    {{ $reservation->special_requests }}
                                </td>
                            </tr>
                            @endif
                            <tr>
                                <td style="padding:8px 0;font-size:13px;color:#6b7280">Status</td>
                                <td style="padding:8px 0;font-size:14px;color:#d97706;font-weight:700;text-transform:capitalize">
                                    {{ $reservation->status }}
                                </td>
                            </tr>
                        </table>

                        <p style="margin:0 0 8px;font-size:13px;color:#6b7280">
                            <strong style="color:#111827">Need to make changes?</strong> Contact the restaurant directly at {{ optional($reservation->provider)->contact_email ?? 'the restaurant' }}.
                        </p>
                    </td>
                </tr>

                <!-- Footer -->
                <tr>
                    <td style="background:#f9fafb;padding:24px 40px;text-align:center;border-top:1px solid #e5e7eb">
                        <p style="margin:0;font-size:12px;color:#9ca3af">
                            © {{ date('Y') }} TravelAI Nepal · All rights reserved
                        </p>
                        <p style="margin:8px 0 0;font-size:12px;color:#9ca3af">
                            <a href="https://travelainepal.com" style="color:#2563eb;text-decoration:none">travelainepal.com</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>