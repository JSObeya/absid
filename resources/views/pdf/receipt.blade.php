<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 12px; margin: 0; padding: 0; }
    .letterhead-bg { position: fixed; top: 0; left: 0; width: 210mm; height: 297mm; z-index: -1; }
    .sheet { padding: 50mm 18mm 34mm 18mm; }
    .header { border-bottom: 2px solid #14532D; padding-bottom: 10px; margin-bottom: 18px; }
    .title { font-size: 19px; font-weight: bold; color: #0F172A; letter-spacing: 0.4px; }
    .sub { margin: 4px 0 0; color: #475569; font-size: 11px; }
    table { width: 100%; border-collapse: collapse; margin-top: 16px; }
    th, td { border: 1px solid #CBD5E1; padding: 9px 10px; text-align: left; }
    th { background: #F1F5F9; font-size: 10.5px; text-transform: uppercase; color: #0F172A; }
    .badge { display: inline-block; background: #16A34A; color: #FFF; padding: 3px 8px; font-size: 10px; font-weight: bold; border-radius: 4px; }
    .meta-box { background: #F8FAFC; border: 1px solid #E2E8F0; padding: 10px 14px; border-radius: 6px; margin-bottom: 14px; }
    .meta-box p { margin: 4px 0; }
    .note { margin-top: 24px; font-size: 10px; color: #475569; line-height: 1.5; border-top: 1px solid #E2E8F0; padding-top: 10px; }
</style>
</head>
<body>
@if(!empty($letterheadDataUri))
    <img src="{{ $letterheadDataUri }}" alt="ABSID Official Letterhead" class="letterhead-bg">
@endif
<div class="sheet">
    @if(empty($letterheadDataUri))
        <div style="margin-bottom: 14px;">
            <strong style="font-size: 16px; color: #14532D;">{{ $orgName }}</strong>
        </div>
    @endif
    <div class="header">
        <div class="title">OFFICIAL PAYMENT RECEIPT</div>
        <p class="sub">
            Receipt No.: <strong>{{ $receipt->receipt_number }}</strong>
            &nbsp;|&nbsp;
            Issued: {{ $receipt->issued_at->timezone('Africa/Lagos')->format('d M Y, g:i A') }} WAT
        </p>
    </div>

    <div class="meta-box">
        <p><strong>Received From:</strong> {{ $invoice->user->name }} ({{ $invoice->user->email }})</p>
        <p><strong>Invoice Number:</strong> {{ $invoice->invoice_number }} &nbsp;|&nbsp; <strong>Status:</strong> <span class="badge">VERIFIED PAID</span></p>
    </div>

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

    <p class="note">
        This is an electronically generated official receipt issued on ABSID letterhead through the official ABSID Membership Portal (<strong>https://absid.org</strong>). All membership application fees are non-refundable.<br>
        Secretariat: {{ $contactAddress ?? '#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State' }} &bull; {{ $contactPhone ?? '+234(0) 803 636 1418 | +234(0) 813 450 6959' }} &bull; {{ $contactEmail ?? 'absedi.ng@gmail.com' }}
    </p>
</div>
</body>
</html>
