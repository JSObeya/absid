@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Member Welfare & Support Information — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Information on ABSID social welfare support and member relief.'))

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-8">
        <span class="text-xs font-bold uppercase tracking-wider text-[#16A34A]">Association Objective 5</span>
        <h1 class="text-3xl font-extrabold text-[#0F172A] mt-2">{{ $cmsPage?->title ?: 'Social Welfare & Member Support' }}</h1>
        <p class="text-slate-700 mt-3 leading-relaxed">
            {{ $cmsPage?->excerpt ?: 'In line with ABSID’s core objective to provide financial assistance, social welfare support, and relief to members, the Association maintains a strictly confidential internal welfare administration workflow for active registered members.' }}
        </p>
        <div class="mt-6 rounded-xl bg-slate-50 border border-slate-200 p-5 text-sm text-slate-700 space-y-2">
            @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
                <div class="prose-absid">{!! $cmsPage->sanitizedBody() !!}</div>
            @else
                <p><strong>Confidentiality Guarantee:</strong> All welfare applications, supporting documents, review notes, and disbursements are strictly confidential and are never exposed publicly.</p>
                <p><strong>Governance Separation:</strong> Welfare eligibility review and approval are separated from financial disbursement authorization and fully logged in immutable audit trails.</p>
            @endif
            <p class="pt-2 border-t border-slate-200/70"><strong>Current Status:</strong>
                @if($welfareEnabled)
                    Active registered members may submit confidential welfare requests via their Member Dashboard.
                @else
                    Online welfare submissions are currently gated pending formal ratification of ABSID’s written welfare policy and eligibility guidelines.
                @endif
            </p>
        </div>
    </div>
</div>
@endsection
