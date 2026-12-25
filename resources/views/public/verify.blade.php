@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Verify ABSID Membership — Public Verification Portal')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Verify ABSID membership and certificate validity.'))

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
    <div class="text-center mb-8">
        <div class="mx-auto h-12 w-12 rounded-2xl bg-[#14532D] text-[#FACC15] flex items-center justify-center mb-3">
            <i data-lucide="shield-check" class="w-6 h-6"></i>
        </div>
        <h1 class="text-3xl font-extrabold text-[#0F172A]">{{ $cmsPage?->title ?: 'Verify an ABSID Member' }}</h1>
        <p class="text-sm text-slate-600 mt-2 max-w-xl mx-auto">
            {{ $cmsPage?->excerpt ?: 'Confirm active membership and certificate validity using an official ABSID Registration Number, Certificate Number, or QR Verification Token.' }}
        </p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
        <form method="GET" action="{{ route('verify.index') }}" class="flex flex-col sm:flex-row gap-3">
            <label for="verify-q" class="sr-only">Registration number or verification token</label>
            <input id="verify-q" type="text" name="q" value="{{ $query }}" required
                   placeholder="e.g. ABSID/PRO/2026/000001 or verification token"
                   class="flex-1 rounded-xl border border-slate-300 px-4 py-3 text-sm font-mono">
            <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-6 py-3 text-sm transition">
                Verify Record
            </button>
        </form>

        @if($searched)
            @if($result)
                <div class="mt-6 rounded-2xl border {{ $result['membership_status_code'] === 'active' ? 'border-emerald-200 bg-emerald-50/70' : 'border-amber-200 bg-amber-50/70' }} p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 border-b border-slate-200/80">
                        <span class="inline-flex items-center gap-1.5 text-sm font-bold {{ $result['membership_status_code'] === 'active' ? 'text-[#14532D]' : 'text-amber-800' }}">
                            <i data-lucide="{{ $result['membership_status_code'] === 'active' ? 'check-circle-2' : 'alert-triangle' }}" class="w-5 h-5"></i>
                            Verification Result Found
                        </span>
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $result['membership_status_code'] === 'active' ? 'bg-emerald-600 text-white' : 'bg-rose-600 text-white' }}">
                            Membership: {{ $result['membership_status'] }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <dt class="text-xs text-slate-500">Member / Entity Name</dt>
                            <dd class="font-bold text-[#0F172A] mt-0.5">{{ $result['display_name'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Registration Number</dt>
                            <dd class="font-mono font-bold text-[#14532D] mt-0.5">{{ $result['registration_number'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Membership Category</dt>
                            <dd class="font-semibold text-[#0F172A] mt-0.5">{{ $result['membership_category'] }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-slate-500">Certificate Validity</dt>
                            <dd class="font-semibold text-[#0F172A] mt-0.5">{{ $result['certificate_validity'] }}</dd>
                        </div>
                        @if($result['registered_at'])
                            <div>
                                <dt class="text-xs text-slate-500">Registration Date</dt>
                                <dd class="font-medium text-slate-700 mt-0.5">{{ $result['registered_at'] }}</dd>
                            </div>
                        @endif
                        @if($result['issued_at'])
                            <div>
                                <dt class="text-xs text-slate-500">Certificate Issuance Date</dt>
                                <dd class="font-medium text-slate-700 mt-0.5">{{ $result['issued_at'] }}</dd>
                            </div>
                        @endif
                    </dl>
                </div>
            @else
                <div class="mt-6 rounded-2xl border border-rose-200 bg-rose-50 p-6 text-center">
                    <p class="font-bold text-rose-900">No Matching Membership Record Found</p>
                    <p class="text-sm text-rose-700 mt-1">Double-check the registration number or verification token and try again.</p>
                </div>
            @endif
        @endif

        <div class="mt-6 text-xs text-slate-500 leading-relaxed border-t border-slate-100 pt-4 prose-absid">
            @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
                {!! $cmsPage->sanitizedBody() !!}
            @else
                <strong>Notice:</strong> Public verification displays only approved membership standing and certificate validity. Private personal data is protected under ABSID privacy controls. ABSID membership confirms professional association affiliation and does not constitute a government licence or regulatory accreditation unless independently stated.
            @endif
        </div>
    </div>
</div>
@endsection
