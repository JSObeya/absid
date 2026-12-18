<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 12px; }
    .header { border-bottom: 3px solid #14532D; padding-bottom: 12px; margin-bottom: 20px; }
    .org { font-size: 16px; font-weight: bold; color: #14532D; }
    .title { font-size: 20px; font-weight: bold; margin-top: 6px; }
    table { width: 100%; border-collapse: collapse; margin-top: 14px; }
    th, td { border: 1px solid #CBD5E1; padding: 8px 10px; text-align: left; }
    th { background: #F1F5F9; font-size: 11px; text-transform: uppercase; }
    .badge { display: inline-block; background: #16A34A; color: #FFF; padding: 3px 8px; font-size: 10px; font-weight: bold; border-radius: 4px; }
</style>
</head>
<body>
<div class="header">
    <div class="org">{{ $orgName }}</div>
    <div class="title">OFFICIAL PAYMENT RECEIPT</div>
    <p style="margin: 4px 0 0; color: #475569;">Receipt No.: <strong>{{ $receipt->receipt_number }}</strong> &nbsp;|&nbsp; Issued: {{ $receipt->issued_at->timezone('Africa/Lagos')->format('d M Y, g:i A') }} WAT</p>
</div>

<p><strong>Received From:</strong> {{ $invoice->user->name }} ({{ $invoice->user->email }})</p>
<p><strong>Invoice Number:</strong> {{ $invoice->invoice_number }} &nbsp;|&nbsp; <strong>Status:</strong> <span class="badge">VERIFIED PAID</span></p>

<table>
    <thead>
        <tr>
            <th>Description</th>
            <th>Payment Method</th>
            <th>Reference</th>
            <th style="text-align: right;">Amount ({{ $payment->currency }})</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td>{{ $invoice->description }}</td>
            <td>{{ $payment->provider->label() }}</td>
            <td>{{ $payment->reference }}</td>
            <td style="text-align: right; font-weight: bold;">{{ $payment->formattedAmount() }}</td>
        </tr>
    </tbody>
</table>

<p style="margin-top: 24px; font-size: 10px; color: #64748B;">
    This is an electronically generated official receipt from the ABSID Membership Portal. Note: All membership application fees are non-refundable.
</p>
</body>
</html>
