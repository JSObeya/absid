<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 20mm; }
    body { font-family: DejaVu Sans, sans-serif; color: #0F172A; text-align: center; }
    .box { border: 4px solid #16A34A; padding: 30px; }
    .org { font-size: 14px; font-weight: bold; color: #14532D; text-transform: uppercase; }
    .title { font-size: 26px; font-weight: bold; margin: 14px 0 8px; }
    .name { font-size: 24px; font-weight: bold; color: #14532D; margin: 14px 0; }
    .prog { font-size: 16px; font-weight: bold; margin: 8px 0; }
    .note { font-size: 10px; color: #64748B; margin-top: 26px; }
</style>
</head>
<body>
<div class="box">
    @if(!empty($logoDataUri))
        <img src="{{ $logoDataUri }}" alt="ABSID Logo" style="height: 56px; margin-bottom: 8px;"><br>
    @endif
    <div class="org">{{ $orgName }}</div>
    <div class="title">CERTIFICATE OF TRAINING PARTICIPATION</div>
    <p>This certifies that</p>
    <div class="name">{{ $registration->participant_name }}</div>
    <p>participated in the ABSID training programme:</p>
    <div class="prog">{{ $programme->title }}</div>
    <p style="font-size: 12px; color: #334155;">
        Held on {{ $programme->starts_at->timezone('Africa/Lagos')->format('d F Y') }}
        &nbsp;|&nbsp; Participation Certificate No.: <strong>{{ $registration->certificate_number }}</strong>
    </p>
    <div class="note">
        Notice: This is a Training Participation Certificate and is distinct from an official ABSID Certificate of Membership.
    </div>
</div>
</body>
</html>
