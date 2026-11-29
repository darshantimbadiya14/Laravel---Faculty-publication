<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>{{ $certification->certificate_number }}</title>
    <style>
        @page { margin: 20px; }
        body { font-family: DejaVu Sans, sans-serif; color: #1e293b; margin: 0; }
        .outer { border: 6px double #b45309; padding: 8px; }
        .inner { border: 1px solid #b45309; padding: 56px 40px; text-align: center; }
        .org { font-size: 13px; letter-spacing: 3px; text-transform: uppercase; color: #64748b; }
        h1 { font-size: 34px; margin: 10px 0 4px 0; color: #b45309; letter-spacing: 2px; }
        .sub { font-size: 13px; color: #64748b; margin-bottom: 14px; }
        .holder { font-size: 30px; font-weight: bold; border-bottom: 1px solid #94a3b8; display: inline-block; padding: 0 30px 4px 30px; margin: 6px 0 10px 0; }
        .name { font-size: 22px; font-weight: bold; margin: 6px 0; }
        .text { font-size: 13px; color: #475569; }
        table.meta { width: 100%; margin-top: 18px; border-collapse: collapse; }
        table.meta td { font-size: 12px; padding: 4px 6px; text-align: left; }
        table.meta td.label { color: #64748b; width: 22%; }
        .badge { display: inline-block; padding: 3px 12px; border-radius: 10px; font-size: 12px; font-weight: bold; color: #fff; }
        .s-active { background: #16a34a; } .s-expired { background: #dc2626; }
        .qr { width: 110px; height: 110px; }
        .foot { font-size: 10px; color: #94a3b8; margin-top: 6px; }
    </style>
</head>
<body>
@php $status = $certification->display_status; @endphp
<div class="outer">
    <div class="inner">
        <div class="org">{{ $certification->issuing_organization }}</div>
        <h1>CERTIFICATE</h1>
        <div class="sub">of Achievement &middot; {{ $certification->category->name }}</div>

        <div class="text">This is to certify that</div>
        <div class="holder">{{ $certification->employee->name }}</div>
        <div class="text">has successfully completed / holds the certification</div>
        <div class="name">{{ $certification->certificate_name }}</div>

        <table class="meta">
            <tr>
                <td style="width:68%; vertical-align: top;">
                    <table style="width:100%; border-collapse: collapse;">
                        <tr><td class="label">Certificate No.</td><td><strong>{{ $certification->certificate_number }}</strong></td></tr>
                        <tr><td class="label">Employee ID</td><td>{{ $certification->employee->employee_code }}</td></tr>
                        <tr><td class="label">Issue Date</td><td>{{ $certification->issue_date->format('d-m-Y') }}</td></tr>
                        <tr><td class="label">Expiry Date</td><td>{{ $certification->expiry_date?->format('d-m-Y') ?? 'No expiry (lifetime)' }}</td></tr>
                        <tr><td class="label">Status</td><td><span class="badge s-{{ $status === 'active' ? 'active' : 'expired' }}">{{ strtoupper($status) }}</span></td></tr>
                    </table>
                </td>
                <td style="text-align:center; vertical-align: top;">
                    <img class="qr" src="{{ $qr }}" alt="QR">
                    <div class="foot">Scan to verify</div>
                </td>
            </tr>
        </table>

        <div class="foot">Verify online: {{ $certification->verify_url }}</div>
        <div class="foot">Registered in the Certification Management Portal. Generated on {{ now()->format('d-m-Y') }}.</div>
    </div>
</div>
</body>
</html>
