<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 18mm; }
    body { font-family: DejaVu Sans, sans-serif; color: #0F172A; margin: 0; padding: 0; }
    .frame { border: 6px solid #14532D; padding: 10px; }
    .inner { border: 2px solid #FACC15; padding: 26px 34px; text-align: center; }
    .org { font-size: 16px; font-weight: bold; color: #14532D; letter-spacing: 0.8px; text-transform: uppercase; }
    .heading { font-size: 30px; font-weight: bold; color: #0F172A; margin: 14px 0 8px; letter-spacing: 1px; }
    .sub { font-size: 12px; color: #475569; margin-bottom: 18px; }
    .member-name { font-size: 26px; font-weight: bold; color: #14532D; border-bottom: 2px solid #16A34A; display: inline-block; padding: 4px 28px 6px; margin: 6px 0 14px; }
    .category { font-size: 15px; font-weight: bold; color: #0F172A; margin: 8px 0; }
    .meta { font-size: 11px; color: #334155; margin-top: 12px; }
    .footer-table { width: 100%; margin-top: 28px; border-collapse: collapse; }
    .footer-table td { vertical-align: bottom; text-align: center; padding: 0 12px; }
    .sig-line { border-top: 1px solid #334155; padding-top: 5px; font-size: 11px; font-weight: bold; }
    .sig-title { font-size: 10px; color: #475569; }
    .qr-box { text-align: right; }
</style>
</head>
<body>
<div class="frame">
    <div class="inner">
        @if($logoDataUri)
            <img src="{{ $logoDataUri }}" alt="ABSID Logo" style="height: 54px; margin-bottom: 8px;">
        @endif
        <div class="org">{{ $orgName }}</div>
        <div class="heading">CERTIFICATE OF MEMBERSHIP</div>
        <div class="sub">This is to certify that</div>

        <div class="member-name">{{ $certificate->snapshot['display_name'] ?? $member->display_name }}</div>

        <div class="category">
            has satisfied all admission requirements and is duly registered as a
            <span style="color: #14532D;">{{ $certificate->snapshot['category_name'] ?? $member->category->name }}</span>
        </div>

        <div class="meta">
            Registration No.: <strong>{{ $certificate->snapshot['registration_number'] ?? $member->registration_number }}</strong>
            &nbsp;&nbsp;|&nbsp;&nbsp;
            Certificate No.: <strong>{{ $certificate->certificate_number }}</strong>
            &nbsp;&nbsp;|&nbsp;&nbsp;
            Issued: <strong>{{ $certificate->issued_at->timezone('Africa/Lagos')->format('d F Y') }}</strong>
        </div>

        <table class="footer-table">
            <tr>
                @foreach($signatories as $sig)
                    <td>
                        @if(!empty($sig['signature_data_uri']))
                            <img src="{{ $sig['signature_data_uri'] }}" alt="Authorized signature" style="height: 44px; margin-bottom: 4px;"><br>
                        @endif
                        <div class="sig-line">{{ $sig['name'] }}</div>
                        <div class="sig-title">{{ $sig['title'] }}</div>
                    </td>
                @endforeach
                <td class="qr-box" style="width: 115px;">
                    <img src="{{ $qrDataUri }}" alt="Verification QR" style="width: 82px; height: 82px;">
                    <div style="font-size: 8px; color: #475569; margin-top: 3px;">Scan to Verify</div>
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
