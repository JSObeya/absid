<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 0; color: #0F172A; }
    .card { width: 242.65pt; height: 153.01pt; position: relative; box-sizing: border-box; overflow: hidden; page-break-after: always; }
    .card:last-child { page-break-after: auto; }
    .card-bg { position: absolute; top: 0; left: 0; width: 242.65pt; height: 153.01pt; z-index: 0; }
    .card-layer { position: relative; z-index: 1; }
    .sample-watermark { position: absolute; top: 58pt; left: 0; width: 242.65pt; text-align: center; font-size: 16pt; font-weight: bold; color: rgba(220, 38, 38, 0.25); transform: rotate(-18deg); z-index: 10; }
    .front-header { background: #14532D; color: #FFFFFF; padding: 7pt 10pt; border-bottom: 3pt solid #FACC15; }
    .front-header .title { font-size: 7.5pt; font-weight: bold; letter-spacing: 0.4px; }
    .front-header .sub { font-size: 5.5pt; color: #BBF7D0; }
    .front-body { padding: 8pt 10pt; }
    .name { font-size: 9.5pt; font-weight: bold; color: #0F172A; margin-bottom: 2pt; }
    .cat { font-size: 7pt; font-weight: bold; color: #16A34A; text-transform: uppercase; }
    .reg { font-size: 7.5pt; font-family: DejaVu Sans Mono, monospace; font-weight: bold; color: #14532D; margin-top: 4pt; }
    .spec { font-size: 6.5pt; color: #475569; margin-top: 3pt; }
    .issued { font-size: 6pt; color: #64748B; margin-top: 5pt; }
    .back { background: {{ !empty($backBgDataUri) ? 'transparent' : '#F8FAFC' }}; }
    .back-inner { padding: 10pt; }
    .back-title { font-size: 7.5pt; font-weight: bold; color: #14532D; border-bottom: 1px solid #CBD5E1; padding-bottom: 4pt; margin-bottom: 6pt; }
    .back-note { font-size: 5.8pt; color: #334155; line-height: 1.4; }
</style>
</head>
<body>
{{-- FRONT SIDE (ID-1: 85.60mm x 53.98mm) --}}
<div class="card">
    @if(!empty($frontBgDataUri))
        <img src="{{ $frontBgDataUri }}" alt="" class="card-bg">
    @endif
    @if(!empty($isSamplePreview))
        <div class="sample-watermark">SAMPLE PREVIEW</div>
    @endif
    <div class="card-layer">
        @if(!empty($frontBgDataUri) && !empty($hideDefaultHeader))
            <div style="height: 36pt;"></div>
        @else
            <div class="front-header">
                <table style="width: 100%; border-collapse: collapse;">
                    <tr>
                        @if(!empty($logoDataUri))
                            <td style="width: 24pt; vertical-align: middle; padding-right: 5pt;">
                                <img src="{{ $logoDataUri }}" alt="ABSID Logo" style="width: 22pt; height: 22pt;">
                            </td>
                        @endif
                        <td style="vertical-align: middle;">
                            <div class="title">ABSID MEMBERSHIP ID CARD</div>
                            <div class="sub">{{ $orgName }}</div>
                        </td>
                    </tr>
                </table>
            </div>
        @endif
        <div class="front-body">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="width: 58pt; vertical-align: top;">
                        @if($photoDataUri)
                            <img src="{{ $photoDataUri }}" style="width: 50pt; height: 60pt; object-fit: cover; border: 1pt solid #CBD5E1; border-radius: 3pt;">
                        @else
                            <div style="width: 50pt; height: 60pt; background: #E2E8F0; border: 1pt solid #CBD5E1; text-align: center; line-height: 60pt; font-size: 6pt; color: #64748B;">
                                {{ ($card->snapshot['applicant_type'] ?? 'individual') === 'business' ? 'ORG' : 'PHOTO' }}
                            </div>
                        @endif
                    </td>
                    <td style="vertical-align: top; padding-left: 6pt;">
                        <div class="name">{{ $card->snapshot['display_name'] ?? $member->display_name }}</div>
                        <div class="cat">{{ $card->snapshot['category_name'] ?? $member->category->name }}</div>
                        <div class="reg">{{ $card->snapshot['registration_number'] ?? $member->registration_number }}</div>
                        @if(!empty($card->snapshot['specialization']))
                            <div class="spec">{{ \Illuminate\Support\Str::limit($card->snapshot['specialization'], 55) }}</div>
                        @endif
                        <div class="issued">Issued: {{ $card->issued_at->timezone('Africa/Lagos')->format('d M Y') }}</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</div>

{{-- BACK SIDE --}}
<div class="card back">
    @if(!empty($backBgDataUri))
        <img src="{{ $backBgDataUri }}" alt="" class="card-bg">
    @endif
    @if(!empty($isSamplePreview))
        <div class="sample-watermark">SAMPLE PREVIEW</div>
    @endif
    <div class="card-layer back-inner">
        <div class="back-title">OFFICIAL VERIFICATION &amp; AUTHORIZATION</div>
        <table style="width: 100%; border-collapse: collapse;">
            <tr>
                <td style="vertical-align: top; padding-right: 8pt;">
                    <div class="back-note">
                        This card identifies the named holder as a registered member of ABSID. Scan the QR code to verify current membership status online at absid.org/verify.
                    </div>
                    @if($contactApproved && ($contactEmail || $contactPhone))
                        <div class="back-note" style="margin-top: 5pt;">
                            <strong>ABSID Secretariat:</strong><br>
                            @if($contactEmail) {{ $contactEmail }}<br> @endif
                            @if($contactPhone) {{ $contactPhone }} @endif
                        </div>
                    @endif
                    <div style="margin-top: 10pt;">
                        @if($signatureDataUri)
                            <img src="{{ $signatureDataUri }}" style="height: 18pt;"><br>
                        @endif
                        <div style="border-top: 0.7pt solid #475569; padding-top: 2pt; font-size: 5.5pt; font-weight: bold;">
                            {{ $card->snapshot['signatory_name'] ?? '' }} — {{ $card->snapshot['signatory_title'] ?? 'Authorized Signatory' }}
                        </div>
                    </div>
                </td>
                <td style="width: 68pt; text-align: right; vertical-align: middle;">
                    <img src="{{ $qrDataUri }}" style="width: 62pt; height: 62pt;">
                    <div style="font-size: 5pt; color: #475569; text-align: center;">Card: {{ $card->card_number }}</div>
                </td>
            </tr>
        </table>
    </div>
</div>
</body>
</html>
