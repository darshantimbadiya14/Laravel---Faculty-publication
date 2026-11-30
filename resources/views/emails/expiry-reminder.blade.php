<!DOCTYPE html>
<html>
<body style="font-family: Arial, Helvetica, sans-serif; color:#222; line-height:1.5;">
    <h2 style="color:#b45309;">Certificate expiry reminder</h2>

    <p>Hello {{ $certification->employee->name }},</p>

    <p>
        Your certificate <strong>{{ $certification->certificate_name }}</strong>
        ({{ $certification->certificate_number }}) will expire
        @if ($daysLeft === 0)
            <strong>today</strong>.
        @else
            in <strong>{{ $daysLeft }} day(s)</strong>, on <strong>{{ $certification->expiry_date->format('d-m-Y') }}</strong>.
        @endif
    </p>

    <table cellpadding="6" style="border-collapse:collapse;">
        <tr><td><strong>Issuing organization</strong></td><td>{{ $certification->issuing_organization }}</td></tr>
        <tr><td><strong>Issue date</strong></td><td>{{ $certification->issue_date->format('d-m-Y') }}</td></tr>
        <tr><td><strong>Expiry date</strong></td><td>{{ $certification->expiry_date->format('d-m-Y') }}</td></tr>
    </table>

    <p>Please log in to the Certification Portal and submit a renewal request before it expires.</p>

    <p><a href="{{ route('login') }}">Open Certification Portal</a></p>

    <p style="color:#777; font-size:12px;">This is an automatic message from the Certification Management Portal.</p>
</body>
</html>
