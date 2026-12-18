@extends('layouts.dashboard')
@section('title', 'Certificate & Membership ID Card — ABSID')
@section('page_title', 'Membership Certificate & Digital ID Card')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="text-lg font-bold">Certificate of Membership (A4 Landscape PDF)</h2>
            @if($activeCertificate)
                <p class="text-xs font-mono text-slate-500 mt-2">{{ $activeCertificate->certificate_number }} &bull; Version {{ $activeCertificate->version }}</p>
                <p class="text-xs text-slate-500 mt-1">Issued: {{ $activeCertificate->issued_at->timezone('Africa/Lagos')->format('d M Y') }}</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('member.certificates.preview', $activeCertificate) }}" target="_blank" class="rounded-xl border border-[#14532D] text-[#14532D] dark:text-emerald-400 px-4 py-2 text-sm font-semibold">
                        Preview PDF
                    </a>
                    <a href="{{ route('member.certificates.download', $activeCertificate) }}" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2 text-sm font-semibold">
                        Download Certificate PDF
                    </a>
                    <a href="{{ route('verify.token', $activeCertificate->verification_token) }}" target="_blank" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-semibold">
                        Public Verification Link
                    </a>
                </div>
            @else
                <p class="text-sm text-slate-500 mt-3">
                    {{ $templatesApproved ? 'Your certificate has not been issued yet. Contact the Membership Officer.' : 'Official certificate issuance is awaiting formal Association approval of the certificate template and authorized signatories.' }}
                </p>
            @endif
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="text-lg font-bold">Digital Membership ID Card (ID-1 Front &amp; Back)</h2>
            @if($activeIdCard)
                <p class="text-xs font-mono text-slate-500 mt-2">{{ $activeIdCard->card_number }} &bull; Version {{ $activeIdCard->version }}</p>
                <p class="text-xs text-slate-500 mt-1">Dimensions: 85.60 mm &times; 53.98 mm (Standard ID-1)</p>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('member.id-cards.download', $activeIdCard) }}" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2 text-sm font-semibold">
                        Download ID Card (PDF)
                    </a>
                    <a href="{{ route('member.id-cards.image', $activeIdCard) }}" class="rounded-xl border border-[#14532D] text-[#14532D] dark:text-emerald-400 px-4 py-2 text-sm font-semibold">
                        Download Card Image (SVG)
                    </a>
                    <a href="{{ route('verify.token', $activeIdCard->verification_token) }}" target="_blank" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-semibold">
                        Verify QR Token
                    </a>
                </div>
            @else
                <p class="text-sm text-slate-500 mt-3">
                    {{ $templatesApproved ? 'Your digital ID card has not been issued yet.' : 'ID card issuance is awaiting formal Association approval of the ID card template and authorized signatory.' }}
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
