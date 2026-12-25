<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 12mm 14mm 14mm 14mm; }
    body { font-family: DejaVu Sans, sans-serif; color: #0F172A; font-size: 9.5px; line-height: 1.35; margin: 0; padding: 0; }
    .header-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    .header-table td { vertical-align: middle; }
    .org-title { font-size: 13.5px; font-weight: bold; color: #0F2A56; text-align: center; letter-spacing: 0.3px; }
    .form-title { font-size: 12px; font-weight: bold; color: #0F172A; text-align: center; margin-top: 2px; }
    .instruction { font-size: 8.5px; font-style: italic; text-align: center; color: #334155; margin: 4px 0 7px; }
    .top-box { width: 100%; border-collapse: collapse; border: 1.2px solid #0F2A56; margin-bottom: 8px; }
    .top-box td { padding: 6px 8px; vertical-align: top; }
    .photo-cell { width: 112px; border-left: 1.2px solid #0F2A56; background: #F1F5F9; text-align: center; vertical-align: middle !important; font-size: 8.5px; font-weight: bold; color: #0F172A; }
    .sec-head { font-size: 10px; font-weight: bold; color: #0F2A56; text-transform: uppercase; margin: 9px 0 4px; }
    .grid { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
    .grid td { border: 0.8px solid #94A3B8; padding: 4.5px 6px; vertical-align: top; }
    .grid td.lbl { width: 32%; font-weight: bold; color: #0F172A; background: #F8FAFC; }
    .cb { display: inline-block; margin-right: 7px; white-space: nowrap; }
    .box { display: inline-block; width: 8px; height: 8px; border: 0.9px solid #0F172A; text-align: center; line-height: 8px; font-size: 7.5px; margin-right: 3px; vertical-align: -1px; }
    .box-checked { background: #14532D; color: #FFFFFF; border-color: #14532D; }
    .decl { font-style: italic; font-size: 9px; line-height: 1.45; margin: 4px 0 8px; color: #1E293B; }
    .divider { border-top: 1.5px dotted #0F2A56; margin: 14px 0 10px; }
    .page-break { page-break-before: always; }
    .footer-note { position: fixed; bottom: -8mm; left: 0; right: 0; text-align: center; font-size: 7.5px; color: #64748B; }
    .val { color: #0F172A; font-weight: normal; }
    .line { display: inline-block; border-bottom: 0.8px solid #334155; min-width: 110px; padding: 0 3px; }
</style>
</head>
<body>
@php
    $p = $application?->profile;
    $catCode = $application?->category?->code;
    $natureSelected = is_array($p?->nature_of_work) ? $p->nature_of_work : [];
    $reasonsSelected = is_array($p?->membership_reasons) ? $p->membership_reasons : [];
    $contribSelected = is_array($p?->contribution_areas) ? $p->contribution_areas : [];
    $check = fn (bool $on) => $on ? '<span class="box box-checked">&#10003;</span>' : '<span class="box">&nbsp;</span>';
@endphp

<div class="footer-note">
    ASSOCIATION OF BENUE SOLAR INSTALLERS AND DEALERS (ABSID) | MEMBERSHIP APPLICATION FORM
    @if(!empty($contactAddress)) &bull; {{ $contactAddress }} @endif
</div>

{{-- PAGE 1 HEADER --}}
<table class="header-table">
    <tr>
        <td style="width: 66px;">
            @if(!empty($logoDataUri))
                <img src="{{ $logoDataUri }}" alt="ABSID Logo" style="width: 56px; height: 56px;">
            @endif
        </td>
        <td>
            <div class="org-title">ASSOCIATION OF BENUE SOLAR INSTALLERS AND DEALERS (ABSID)</div>
            <div class="form-title">MEMBERSHIP APPLICATION FORM</div>
            <div class="instruction">Please complete this form in BLOCK LETTERS. Fields marked * are required.</div>
        </td>
        <td style="width: 66px;"></td>
    </tr>
</table>

<table class="top-box">
    <tr>
        <td>
            <div style="margin-bottom: 6px;">
                <strong>Membership No. <em>(Official Use)</em>:</strong>
                <span class="line" style="min-width: 190px;">{{ $application?->member?->registration_number ?? '' }}</span>
                @if($application)
                    &nbsp;&nbsp;<strong>Ref:</strong> <span style="font-family: monospace;">{{ $application->reference }}</span>
                @endif
            </div>
            <div style="margin-bottom: 6px;">
                <strong>Application Date:</strong>
                <span class="line" style="min-width: 95px;">{{ $application?->created_at?->timezone('Africa/Lagos')->format('d / m / Y') ?? '' }}</span>
                &nbsp;&nbsp;<strong>Membership Category:</strong>
                <span class="cb">{!! $check($catCode === 'PRO') !!}Professional</span>
                <span class="cb">{!! $check($catCode === 'ASS') !!}Associate</span>
                <span class="cb">{!! $check($catCode === 'HON') !!}Honorary</span>
            </div>
            <div>
                <strong>Applicant’s Full Name:</strong>
                <span class="line" style="min-width: 280px;">{{ $p?->full_name ?? $application?->user?->name ?? '' }}</span>
            </div>
        </td>
        <td class="photo-cell">
            @if(!empty($applicantPhotoDataUri))
                <img src="{{ $applicantPhotoDataUri }}" alt="Passport Photograph" style="max-width: 95px; max-height: 95px;">
            @else
                <div style="padding: 8px 0;">PASSPORT<br>PHOTOGRAPHS</div>
                <div style="margin-top: 22px; font-weight: normal;">2 copies</div>
            @endif
        </td>
    </tr>
</table>

{{-- SECTION A --}}
<div class="sec-head">A. Personal Information</div>
<table class="grid">
    <tr>
        <td class="lbl">1. Date of Birth (Age range)*</td>
        <td>
            @foreach(\App\Models\ApplicantProfile::AGE_RANGES as $range)
                <span class="cb">{!! $check($p?->age_range === $range) !!}{{ $range }}</span>
            @endforeach
        </td>
    </tr>
    <tr>
        <td class="lbl">2. Gender (optional)</td>
        <td>
            @foreach(\App\Models\ApplicantProfile::GENDERS as $g)
                <span class="cb">{!! $check($p?->gender === $g) !!}{{ $g }}</span>
            @endforeach
        </td>
    </tr>
    <tr>
        <td class="lbl">3. Nationality*</td>
        <td>{{ $p?->nationality ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">4. Residential Address*</td>
        <td>{{ $p?->address ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">5. Town / LGA / State*</td>
        <td>{{ collect([$p?->town, $p?->lga, $p?->state])->filter()->implode(' / ') }}</td>
    </tr>
    <tr>
        <td class="lbl">6. Phone Number (WhatsApp)*</td>
        <td>
            <span style="display: inline-block; width: 48%;">{{ $p?->phone ?? '' }}</span>
            <strong>Alternative:</strong> {{ $p?->alt_phone ?? '' }}
        </td>
    </tr>
    <tr>
        <td class="lbl">7. Email Address*</td>
        <td>{{ $p?->email ?? $application?->user?->email ?? '' }}</td>
    </tr>
</table>

{{-- SECTION B --}}
<div class="sec-head">B. Professional / Business Information*</div>
<table class="grid">
    <tr>
        <td class="lbl">8. Company / Business Name*</td>
        <td>{{ $p?->business_name ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">9. Business / Office Address*</td>
        <td>{{ $p?->business_address ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">10. Position / Job Title*</td>
        <td>
            <span style="display: inline-block; width: 55%;">{{ $p?->occupation ?? '' }}</span>
            <strong>Years in the industry:</strong> {{ $p?->experience_years !== null ? $p->experience_years.' yrs' : '' }}
        </td>
    </tr>
    <tr>
        <td class="lbl">11. Nature of Business / Work*</td>
        <td>
            @foreach(\App\Models\ApplicantProfile::NATURE_OF_WORK_OPTIONS as $opt)
                <span class="cb">{!! $check(in_array($opt, $natureSelected, true)) !!}{{ $opt }}@if($opt === 'Other'): <span class="line" style="min-width: 75px;">{{ $p?->nature_of_work_other ?? '' }}</span>@endif</span>
            @endforeach
        </td>
    </tr>
    <tr>
        <td class="lbl">12. Main Products / Services*</td>
        <td>{{ $p?->main_products_services ?: ($p?->specialization_summary ?? '') }}</td>
    </tr>
    <tr>
        <td class="lbl">13. Areas of Operation*</td>
        <td>{{ $p?->areas_of_operation ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">14. Relevant Qualifications / Certifications*</td>
        <td>{{ collect([$p?->qualifications, $p?->certifications, $p?->technical_training])->filter()->implode(' | ') }}</td>
    </tr>
</table>

{{-- SECTION C --}}
<div class="sec-head">C. Membership Interest and Contribution</div>
<table class="grid">
    <tr>
        <td class="lbl">15. Reason for seeking membership*</td>
        <td>
            @foreach(\App\Models\ApplicantProfile::MEMBERSHIP_REASON_OPTIONS as $opt)
                <span class="cb">{!! $check(in_array($opt, $reasonsSelected, true)) !!}{{ $opt }}@if($opt === 'Others') <em>(specify)</em>: <span class="line" style="min-width: 90px;">{{ $p?->membership_reasons_other ?? '' }}</span>@endif</span>
            @endforeach
        </td>
    </tr>
    <tr>
        <td class="lbl">16. Areas in which you can contribute*</td>
        <td>
            @foreach(\App\Models\ApplicantProfile::CONTRIBUTION_AREA_OPTIONS as $opt)
                <span class="cb">{!! $check(in_array($opt, $contribSelected, true)) !!}{{ $opt }}@if($opt === 'Other'): <span class="line" style="min-width: 80px;">{{ $p?->contribution_areas_other ?? '' }}</span>@endif</span>
            @endforeach
        </td>
    </tr>
    <tr>
        <td class="lbl">17. Professional / Trade Associations (if any)</td>
        <td>{{ $p?->trade_associations ?? '' }}</td>
    </tr>
</table>

{{-- SECTION D (REFEREE I) --}}
<div class="sec-head">D. Referee I / Introduction (If Applicable)*</div>
<table class="grid">
    <tr>
        <td class="lbl">18. Name of Referee</td>
        <td>{{ $p?->referee_1_name ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">19. Referee’s Organisation / Position</td>
        <td>{{ $p?->referee_1_org_position ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">20. Referee’s Phone Number / WhatsApp</td>
        <td>{{ $p?->referee_1_phone ?? '' }}</td>
    </tr>
</table>

{{-- PAGE 2 --}}
<div class="page-break"></div>

<table class="header-table">
    <tr>
        <td style="width: 66px;">
            @if(!empty($logoDataUri))
                <img src="{{ $logoDataUri }}" alt="ABSID Logo" style="width: 56px; height: 56px;">
            @endif
        </td>
        <td>
            <div class="org-title">ASSOCIATION OF BENUE SOLAR INSTALLERS AND DEALERS (ABSID)</div>
            <div class="form-title">MEMBERSHIP APPLICATION FORM</div>
            <div class="instruction">Please complete this form in BLOCK LETTERS. Fields marked * are required.</div>
        </td>
        <td style="width: 66px;"></td>
    </tr>
</table>

<div class="sec-head">Referee II / Introduction (If Applicable)*</div>
<table class="grid">
    <tr>
        <td class="lbl">18. Name of Referee</td>
        <td>{{ $p?->referee_2_name ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">19. Referee’s Organisation / Position</td>
        <td>{{ $p?->referee_2_org_position ?? '' }}</td>
    </tr>
    <tr>
        <td class="lbl">20. Referee’s Phone Number / WhatsApp</td>
        <td>{{ $p?->referee_2_phone ?? '' }}</td>
    </tr>
</table>

{{-- SECTION E --}}
<div class="sec-head" style="margin-top: 12px;">E. Applicant’s Declaration*</div>
<p class="decl">{{ \App\Models\ApplicantProfile::OFFICIAL_DECLARATION_TEXT }}</p>
<table class="grid">
    <tr>
        <td class="lbl" style="padding: 12px 8px;">Applicant’s Name &amp; Signature</td>
        <td style="padding: 12px 8px;">
            <span style="display: inline-block; width: 58%;">{{ $application?->declaration_signed_name ?? '' }}</span>
            <strong>Sign / Date:</strong> {{ $application?->declaration_signed_at?->timezone('Africa/Lagos')->format('d / m / Y') ?? '' }}
        </td>
    </tr>
</table>

<div class="divider"></div>

{{-- SECTION F --}}
<div class="sec-head">F. For Official Use Only</div>
@php
    $st = $application?->status?->value;
    $isApproved = in_array($st, ['approved', 'awaiting_registration_fee', 'registration_fee_paid', 'registration_completed'], true);
    $isDeclined = $st === 'rejected';
    $isPending = $application !== null && ! $isApproved && ! $isDeclined;
@endphp
<table class="grid">
    <tr>
        <td class="lbl">Application Status</td>
        <td>
            <span class="cb" style="margin-right: 28px;">{!! $check($isApproved) !!}Approved</span>
            <span class="cb" style="margin-right: 28px;">{!! $check($isPending) !!}Pending</span>
            <span class="cb">{!! $check($isDeclined) !!}Declined</span>
        </td>
    </tr>
    <tr>
        <td class="lbl">Membership Category / Number</td>
        <td>
            @if($application)
                {{ $application->category?->name }}
                @if($application->member?->registration_number) &mdash; <strong>{{ $application->member->registration_number }}</strong> @endif
            @endif
        </td>
    </tr>
    <tr>
        <td class="lbl">Dues / Fees Received</td>
        <td>
            <span style="display: inline-block; width: 32%;"><strong>Amount:</strong></span>
            <span style="display: inline-block; width: 36%;"><strong>Receipt No.:</strong></span>
            <span><strong>Date:</strong></span>
        </td>
    </tr>
    <tr>
        <td class="lbl">Reviewed / Approved By</td>
        <td>
            <span style="display: inline-block; width: 55%;"><strong>Name:</strong></span>
            <span><strong>Position:</strong></span>
        </td>
    </tr>
    <tr>
        <td class="lbl">Authorised Signature</td>
        <td>
            <span style="display: inline-block; width: 55%;">&nbsp;</span>
            <span><strong>Date:</strong></span>
        </td>
    </tr>
    <tr>
        <td class="lbl" style="height: 36px;">Remarks</td>
        <td>&nbsp;</td>
    </tr>
</table>

</body>
</html>
