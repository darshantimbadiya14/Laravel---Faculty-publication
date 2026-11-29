<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Certification Report</title>
    <style>
        @page { margin: 28px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h2 { margin: 0 0 2px 0; }
        .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th { background: #1e293b; color: #fff; text-align: left; padding: 6px; font-size: 9px; }
        td { padding: 5px 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .s { font-weight: bold; }
        .s-active { color: #16a34a; } .s-pending { color: #d97706; } .s-expired { color: #dc2626; } .s-rejected { color: #64748b; }
    </style>
</head>
<body>
    <h2>Certification Report</h2>
    <div class="muted">Generated on {{ now()->format('d-m-Y h:i A') }} &middot; Total records: {{ $items->count() }}</div>

    <table>
        <thead>
        <tr>
            <th>#</th><th>Certificate No</th><th>Certificate Name</th><th>Holder</th><th>Category</th>
            <th>Organization</th><th>Issue</th><th>Expiry</th><th>Status</th>
        </tr>
        </thead>
        <tbody>
        @forelse ($items as $i => $c)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $c->certificate_number }}</td>
                <td>{{ $c->certificate_name }}</td>
                <td>{{ $c->employee?->name }}<br><span class="muted">{{ $c->employee?->employee_code }}</span></td>
                <td>{{ $c->category?->name }}</td>
                <td>{{ $c->issuing_organization }}</td>
                <td>{{ $c->issue_date->format('d-m-Y') }}</td>
                <td>{{ $c->expiry_date?->format('d-m-Y') ?? 'No expiry' }}</td>
                <td class="s s-{{ $c->display_status }}">{{ ucfirst($c->display_status) }}</td>
            </tr>
        @empty
            <tr><td colspan="9" style="text-align:center">No records found.</td></tr>
        @endforelse
        </tbody>
    </table>
</body>
</html>
