@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'About ABSID — Association of Benue Solar Installers and Dealers')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'About the Association of Benue Solar Installers and Dealers (ABSID).'))

@section('content')
<div class="bg-[#0F172A] text-white py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <span class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">A Professional, Non-Profit and Non-Partisan Association</span>
        <h1 class="text-3xl sm:text-4xl font-extrabold mt-2">{{ $cmsPage?->title ?: 'Association of Benue Solar Installers and Dealers (ABSID)' }}</h1>
        <p class="text-slate-300 mt-3 max-w-3xl text-base leading-relaxed">
            {{ $cmsPage?->excerpt ?: 'Vision, Mission, Objectives and Membership Criteria of the Association — uniting solar-energy practitioners and businesses for capacity building, technical standards advancement, and responsible industry growth.' }}
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">
    @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
        <div class="bg-white rounded-2xl border border-slate-200 p-8 prose-absid">
            {!! $cmsPage->sanitizedBody() !!}
        </div>
    @endif
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-7">
            <h2 class="text-lg font-bold text-[#14532D] mb-2">A. Vision</h2>
            <p class="text-slate-700 leading-relaxed">{{ $vision }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-7">
            <h2 class="text-lg font-bold text-[#14532D] mb-2">B. Mission</h2>
            <p class="text-slate-700 leading-relaxed">{{ $mission }}</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-8">
        <h2 class="text-2xl font-bold text-[#0F172A] mb-6">C. Objectives</h2>
        <ol class="space-y-4">
            @foreach($objectives as $idx => $obj)
                <li class="flex items-start gap-3.5">
                    <span class="h-7 w-7 shrink-0 rounded-lg bg-[#14532D] text-[#FACC15] text-xs font-bold flex items-center justify-center mt-0.5">{{ $idx + 1 }}</span>
                    <span class="text-slate-700 leading-relaxed">{{ $obj }}</span>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-8">
        <h2 class="text-2xl font-bold text-[#0F172A] mb-2">Executive Council &amp; Organizational Governance</h2>
        <p class="text-sm text-slate-600 mb-6">
            ABSID operates under its Constitution through the General Body and the Executive Council. Executive profiles are displayed below only when officially appointed and approved in the portal.
        </p>

        @if($executives->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @foreach($executives as $exec)
                    <div class="rounded-xl border border-slate-200 p-5 bg-[#F8FAFC]">
                        <p class="text-xs font-bold uppercase text-[#16A34A]">{{ $exec->title }}</p>
                        <p class="text-base font-bold text-[#0F172A] mt-1">{{ $exec->user?->name }}</p>
                        @if($exec->portrait_id)<img class="w-32 rounded-lg" alt="{{ $exec->user?->name }}" src="{{ route('media.file',$exec->portrait_id) }}">@endif
                        <p class="whitespace-pre-line">{{ $exec->public_bio }}</p>
                        <p class="text-xs text-slate-500 mt-1">Appointed {{ $exec->appointed_at->format('M Y') }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-xl bg-slate-50 border border-dashed border-slate-300 p-6 text-sm text-slate-600">
                Official Executive Council profiles will be published here once confirmed and entered by the Association Secretariat.
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-8">
        <h2 class="text-xl font-bold text-[#0F172A] mb-4">Governance Documents &amp; Policies</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @foreach($governancePages as $gp)
                <a href="{{ route('page.show', $gp->slug) }}" class="rounded-xl border border-slate-200 p-5 hover:border-[#16A34A] transition">
                    <h3 class="font-bold text-[#0F172A] text-sm">{{ $gp->title }}</h3>
                    <p class="text-xs text-slate-600 mt-1">{{ $gp->excerpt }}</p>
                </a>
            @endforeach
        </div>
    </div>
</div>
@endsection
