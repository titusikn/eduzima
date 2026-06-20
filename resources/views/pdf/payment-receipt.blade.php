<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; }
        h1 { font-size: 20px; margin-bottom: 4px; }
        .muted { color: #64748b; }
        table { width: 100%; margin-top: 20px; border-collapse: collapse; }
        td { padding: 8px 0; border-bottom: 1px solid #e2e8f0; }
        .total { font-size: 16px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>{{ $school->name }}</h1>
    <p class="muted">Payment receipt</p>
    <table>
        <tr><td>Receipt no.</td><td><strong>{{ $payment->receipt_number }}</strong></td></tr>
        <tr><td>Student</td><td>{{ $payment->student?->fullName() }}</td></tr>
        <tr><td>Fee</td><td>{{ $payment->fee?->feeStructure?->name }}</td></tr>
        <tr><td>Invoice</td><td>{{ $payment->invoice_number }}</td></tr>
        <tr><td>Method</td><td>{{ $payment->method?->label() ?? $payment->method }}</td></tr>
        <tr><td>Transaction ID</td><td>{{ $payment->transaction_id }}</td></tr>
        <tr><td>Date</td><td>{{ $payment->paid_at?->format('F j, Y g:i A') ?? 'Pending' }}</td></tr>
        <tr><td class="total">Amount paid</td><td class="total">{{ $currency }}{{ number_format($payment->amount, 2) }}</td></tr>
    </table>
    <p class="muted" style="margin-top: 32px;">Generated {{ now()->format('M j, Y') }}</p>
</body>
</html>
