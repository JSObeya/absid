<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 12px; margin: 0; padding: 0; }
    .letterhead-bg { position: fixed; top: 0; left: 0; width: 210mm; height: 297mm; z-index: -1; }
    .sheet { padding: 52mm 20mm 34mm 20mm; }
    .ref-row { font-size: 11px; color: #334155; margin-bottom: 24px; }
    .heading { font-size: 16px; font-weight: bold; color: #14532D; text-transform: uppercase; border-bottom: 1.5px solid #CBD5E1; padding-bottom: 6px; margin-bottom: 14px; }
    p { line-height: 1.65; color: #1E293B; margin: 0 0 12px; }
</style>
</head>
<body>
@if(!empty($letterheadDataUri))
    <img src="{{ $letterheadDataUri }}" alt="ABSID Official Letterhead" class="letterhead-bg">
@endif
<div class="sheet">
    <div class="ref-row">
        <strong>Our Ref:</strong> ABSID/SEC/{{ now()->format('Y') }}/______
        &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
        <strong>Date:</strong> {{ now('Africa/Lagos')->format('d F Y') }}
    </div>
    <div class="heading">Official Association Letterhead Template</div>
    <p>
        This printable A4 letterhead is officially configured for correspondence, payment receipts, and administrative documents issued by the <strong>{{ $orgName }}</strong>.
    </p>
    <p>
        <strong>Secretariat Address:</strong> {{ $contactAddress }}<br>
        <strong>Telephone:</strong> {{ $contactPhone }}<br>
        <strong>Email:</strong> {{ $contactEmail }}<br>
        <strong>Website:</strong> https://absid.org
    </p>
</div>
</body>
</html>
