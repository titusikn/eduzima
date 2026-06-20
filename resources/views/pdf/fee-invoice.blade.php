<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $fee->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 20px; }
        table { width: 100%; margin-top: 16px; border-collapse: collapse; }
        td, th { padding: 8px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background: #f8fafc; }
    </style>
</head>
<body>
    <h1>{{ $school->name }}</h1>
    <p>Invoice <strong>{{ $fee->invoice_number }}</strong></p>
    <table>
        <tr><td>Student</td><td>{{ $fee->student?->fullName() }} ({{ $fee->student?->admission_number }})</td></tr>
        <tr><td>Fee type</td><td>{{ $fee->feeStructure?->name }}</td></tr>
        <tr><td>Due date</td><td>{{ $fee->due_date?->format('F j, Y') ?? '—' }}</td></tr>
        <tr><td>Gross amount</td><td>{{ $currency }}{{ number_format($fee->amount, 2) }}</td></tr>
        @if($fee->discount_amount > 0)
        <tr><td>Discount</td><td>-{{ $currency }}{{ number_format($fee->discount_amount, 2) }}</td></tr>
        @endif
        <tr><td><strong>Net due</strong></td><td><strong>{{ $currency }}{{ number_format($fee->netAmount(), 2) }}</strong></td></tr>
        <tr><td>Paid</td><td>{{ $currency }}{{ number_format($fee->paid_amount, 2) }}</td></tr>
        <tr><td>Balance</td><td>{{ $currency }}{{ number_format($fee->balance(), 2) }}</td></tr>
        <tr><td>Status</td><td>{{ $fee->status->label() }}</td></tr>
    </table>
    @if($fee->payments->isNotEmpty())
    <h3 style="margin-top: 24px;">Payment history</h3>
    <table>
        <thead><tr><th>Date</th><th>Receipt</th><th>Amount</th></tr></thead>
        <tbody>
            @foreach($fee->payments as $p)
            <tr>
                <td>{{ $p->paid_at?->format('M j, Y') ?? '—' }}</td>
                <td>{{ $p->receipt_number }}</td>
                <td>{{ $currency }}{{ number_format($p->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</body>
</html>
