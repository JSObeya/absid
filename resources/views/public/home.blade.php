@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'ABSID — Association of Benue Solar Installers and Dealers')
@section('meta_description', $cmsPage?->meta_description ?: 'Official portal of the Association of Benue Solar Installers and Dealers (ABSID) — promoting sustainable renewable-energy access, technical standards, training, and verified membership.')

@section('content')
@foreach($publicNotices as $notice)
    <aside class="bg-emerald-50 px-5 py-3 text-center text-slate-900"><strong>{{ $notice->title }}</strong> {{ $notice->body }} @if($notice->attachment)<a class="underline" href="{{ route('notice.file',$notice->id) }}">Download notice PDF</a>@endif</aside>
@endforeach
@foreach($siteLayout['sections'] as $sectionId)
@switch($sectionId)
@case(0)
@php
    $hero = $siteLayout['hero'] ?? [];
@endphp
<section class="relative overflow-hidden bg-[#0F172A] text-white">
    @if(!empty($hero['image']))
        <img class="absolute inset-0 h-full w-full object-cover opacity-20" alt="{{ $hero['alt'] ?? '' }}" src="{{ route('media.file',$hero['image']) }}">
    @endif
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
        <div class="lg:col-span-7 space-y-6">
            <div class="inline-flex items-center gap-2 rounded-full bg-emerald-950/80 border border-emerald-700/60 px-3.5 py-1.5 text-xs font-semibold text-emerald-300">
                <i data-lucide="sun" class="w-3.5 h-3.5 text-[#FACC15]"></i>
                Professional &bull; Non-Profit &bull; Non-Partisan Association
            </div>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight text-white">
                {{ $siteLayout['headline'] ?: ($cmsPage?->title ?: $heroHeadline) }}
            </h1>
            <p class="text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
                @if(!empty($hero['support']))
                    {{ $hero['support'] }}
                @elseif($cmsPage?->excerpt)
                    {{ $cmsPage->excerpt }}
                @else
                    The <strong class="text-white">Association of Benue Solar Installers and Dealers (ABSID)</strong> unites solar-energy engineers, installers, dealers, technicians, consultants, and industry stakeholders to advance technical safety, competence, and responsible renewable-energy growth.
                @endif
            </p>
            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a href="{{ route(!empty($hero['primary_route']) ? $hero['primary_route'] : 'register') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#16A34A] hover:bg-emerald-500 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition">
                    <i data-lucide="user-plus" class="w-4 h-4"></i>
                    {{ !empty($hero['primary']) ? $hero['primary'] : 'Become a Member' }}
                </a>
                <a href="{{ route(!empty($hero['secondary_route']) ? $hero['secondary_route'] : 'verify.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 px-6 py-3.5 text-sm font-semibold text-white transition">
                    <i data-lucide="shield-check" class="w-4 h-4 text-[#FACC15]"></i>
                    {{ !empty($hero['secondary']) ? $hero['secondary'] : 'Verify a Member' }}
                </a>
                <a href="{{ route('membership.info') }}" class="inline-flex items-center gap-1.5 px-4 py-3 text-sm font-semibold text-slate-300 hover:text-[#FACC15] transition">
                    Fees &amp; Procedure <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </a>
            </div>
        </div>

        {{-- Clean Illustrative Solar Graphic (explicitly labeled as illustrative) --}}
        <div class="lg:col-span-5">
            <div class="rounded-2xl bg-slate-900/90 border border-slate-700/80 p-6 shadow-xl">
                <svg viewBox="0 0 420 260" class="w-full h-auto rounded-xl bg-[#0B1324]" role="img" aria-label="Illustrative solar photovoltaic array and clean energy symbol">
                    <circle cx="340" cy="60" r="34" fill="#FACC15" opacity="0.92"/>
                    <circle cx="340" cy="60" r="52" fill="#FACC15" opacity="0.16"/>
                    <g stroke="#16A34A" stroke-width="1.5" fill="#14532D" opacity="0.95">
                        <polygon points="45,215 110,120 250,120 205,215"/>
                        <polygon points="220,215 262,135 375,135 345,215"/>
                    </g>
                    <g stroke="#86EFAC" stroke-width="0.9" opacity="0.45">
                        <line x1="77" y1="168" x2="227" y2="168"/>
                        <line x1="93" y1="144" x2="238" y2="144"/>
                        <line x1="145" y1="120" x2="95" y2="215"/>
                        <line x1="195" y1="120" x2="150" y2="215"/>
                        <line x1="241" y1="175" x2="360" y2="175"/>
                        <line x1="305" y1="135" x2="278" y2="215"/>
                        <line x1="340" y1="135" x2="312" y2="215"/>
                    </g>
                    <rect x="0" y="215" width="420" height="45" fill="#14532D" opacity="0.55"/>
                </svg>
                <div class="mt-4 flex items-center justify-between text-xs text-slate-400">
                    <span>Illustrative renewable-energy graphic</span>
                    <span class="text-emerald-400 font-semibold">Technical Safety &amp; Standards</span>
                </div>
                @if($verifiedStats['has_records'])
                    <div class="mt-4 pt-4 border-t border-slate-800 grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-2xl font-extrabold text-white">{{ number_format($verifiedStats['active_members']) }}</p>
                            <p class="text-xs text-slate-400">Verified Active Members</p>
                        </div>
                        <div>
                            <p class="text-2xl font-extrabold text-[#FACC15]">{{ number_format($verifiedStats['professional_members']) }}</p>
                            <p class="text-xs text-slate-400">Professional Practitioners</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>
@if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-10">
    <div class="bg-white rounded-2xl border border-slate-200 p-7 sm:p-8 shadow-xs prose-absid">
        {!! $cmsPage->sanitizedBody() !!}
    </div>
</section>
@endif

@break
@case(1)
{{-- Vision & Mission --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="max-w-3xl mb-8">
        <span class="text-xs font-bold uppercase tracking-wider text-[#16A34A]">Authoritative Identity</span>
        <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] mt-1">Vision, Mission, Objectives, and Membership Criteria of the Association</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="bg-white rounded-2xl border border-slate-200 p-8 shadow-xs">
            <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#14532D] mb-3">
                <i data-lucide="compass" class="w-4 h-4 text-[#16A34A]"></i> Vision
            </div>
            <p class="text-slate-700 text-base leading-relaxed">{{ $vision }}</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-8 shadow-xs">
            <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#14532D] mb-3">
                <i data-lucide="target" class="w-4 h-4 text-[#16A34A]"></i> Mission
            </div>
            <p class="text-slate-700 text-base leading-relaxed">{{ $mission }}</p>
        </div>
    </div>
</section>

@break
@case(2)
{{-- Seven Official Objectives --}}
<section class="bg-white border-y border-slate-200 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-10">
            <span class="text-xs font-bold uppercase tracking-wider text-[#16A34A]">Seven Core Objectives</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] mt-1">Objectives</h2>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach($objectives as $idx => $obj)
                <div class="rounded-2xl border border-slate-200 bg-[#F8FAFC] p-6 flex gap-4">
                    <div class="h-9 w-9 shrink-0 rounded-xl bg-[#14532D] text-[#FACC15] font-extrabold text-sm flex items-center justify-center">
                        {{ $idx + 1 }}
                    </div>
                    <p class="text-sm text-slate-700 leading-relaxed">{{ $obj }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@break
@case(3)
{{-- Membership Categories & Official Fees --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-10">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#16A34A]">Membership &amp; Registration</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] mt-1">Membership Categories</h2>
            <p class="text-sm text-slate-600 mt-1">Membership of the Association shall consist of the following three categories: All application fees are non-refundable, and the one-time registration fee is payable strictly after approval.</p>
        </div>
        <a href="{{ route('membership.info') }}" class="text-sm font-semibold text-[#14532D] hover:underline inline-flex items-center gap-1">
            Full Eligibility &amp; Tracking <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @foreach($categories as $category)
            @php $fee = $category->activeFeeSchedule; @endphp
            <div class="bg-white rounded-2xl border {{ $category->code === 'PRO' ? 'border-[#14532D] ring-1 ring-[#14532D]/15' : 'border-slate-200' }} p-7 flex flex-col justify-between shadow-xs">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="rounded-full bg-emerald-50 text-[#14532D] px-3 py-1 text-xs font-bold">{{ $category->code }}</span>
                        @if(!$category->allows_self_application)
                            <span class="rounded-full bg-amber-50 text-amber-800 px-2.5 py-0.5 text-[11px] font-semibold">General Body Conferral</span>
                        @endif
                    </div>
                    <h3 class="text-xl font-bold text-[#0F172A]">{{ $category->name }}</h3>
                    <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $category->description }}</p>

                    @if($fee)
                        <div class="mt-6 pt-5 border-t border-slate-100 space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-slate-500">Application Fee (Non-refundable)</span>
                                <span class="font-bold text-[#0F172A]">{{ \App\Models\MembershipFeeSchedule::formatNgn($fee->application_fee_kobo) }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-slate-500">Registration Fee (Post-approval)</span>
                                <span class="font-bold text-[#0F172A]">{{ \App\Models\MembershipFeeSchedule::formatNgn($fee->registration_fee_kobo) }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-slate-100 text-base">
                                <span class="font-semibold text-[#14532D]">Total Initial Fees</span>
                                <span class="font-extrabold text-[#14532D]">{{ \App\Models\MembershipFeeSchedule::formatNgn($fee->totalInitialKobo()) }}</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-6">
                    @if($category->allows_self_application)
                        <a href="{{ route('register') }}" class="block w-full text-center rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm transition">
                            Apply as {{ $category->name }}
                        </a>
                    @else
                        <a href="{{ route('membership.info') }}" class="block w-full text-center rounded-xl border border-slate-300 hover:bg-slate-50 text-slate-700 font-semibold py-2.5 text-sm transition">
                            Nomination &amp; Conferral Process
                        </a>
                    @endif
                </div>
            </div>
        @endforeach
    </div>
</section>

@break
@case(4)
{{-- Application Procedure --}}
<section class="bg-[#0F172A] text-white py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-2xl mb-10">
            <span class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Transparent Governance</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold mt-1">Membership Application Procedure</h2>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            @foreach([
                ['1', 'Account & Fee', 'Create an account, verify your email, select your category, and pay the non-refundable application fee.'],
                ['2', 'Official Form', 'Once verified, the General Secretary issues your official form for profile details & private document uploads.'],
                ['3', '2 Exec Endorsements', 'Following screening, two distinct Executive Council members review and endorse your application.'],
                ['4', 'Council Approval', 'The Executive Council records its formal approval (plus General Body conferral for Honorary nominees).'],
                ['5', 'Registration Complete', 'Pay the one-time ₦10,000 registration fee to receive your unique ABSID Registration Number & credentials.'],
            ] as [$step, $title, $desc])
                <div class="rounded-2xl bg-slate-900 border border-slate-800 p-5">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-[#14532D] text-[#FACC15] font-bold text-sm mb-3">{{ $step }}</span>
                    <h3 class="font-bold text-white text-sm">{{ $title }}</h3>
                    <p class="text-xs text-slate-400 mt-1.5 leading-relaxed">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

@break
@case(10)
@case(11)
@case(12)
@case(5)
{{-- Upcoming Training, Announcements & Technical Resources --}}
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 grid grid-cols-1 lg:grid-cols-3 gap-8">
    @if(in_array($sectionId,[5,10]))
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#0F172A]">Upcoming Training &amp; Events</h2>
            <a href="{{ route('training.index') }}" class="text-xs font-semibold text-[#14532D] hover:underline">View all</a>
        </div>
        @forelse($upcomingEvents as $ev)
            <a href="{{ route('training.show', $ev->slug) }}" class="block py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 rounded-lg px-2 -mx-2 transition">
                <p class="text-xs font-semibold text-[#16A34A]">{{ $ev->starts_at->timezone('Africa/Lagos')->format('d M Y, g:i A') }}</p>
                <p class="text-sm font-bold text-[#0F172A] mt-0.5">{{ $ev->title }}</p>
                <p class="text-xs text-slate-500 mt-0.5">{{ $ev->is_online ? 'Online' : ($ev->venue ?: 'Venue TBA') }}</p>
            </a>
        @empty
            <p class="text-sm text-slate-500 py-4">No upcoming training programmes published yet. Check back soon.</p>
        @endforelse
    </div>

    @endif
    @if(in_array($sectionId,[5,11]))
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#0F172A]">Latest Announcements</h2>
            <a href="{{ route('news.index') }}" class="text-xs font-semibold text-[#14532D] hover:underline">View all</a>
        </div>
        @forelse($latestPosts as $post)
            <a href="{{ route('news.show', $post->slug) }}" class="flex items-start gap-3 py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 rounded-lg px-2 -mx-2 transition">
                @if($post->featuredImageUrl())
                    <img src="{{ $post->featuredImageUrl() }}" alt="{{ $post->featured_image_alt ?: $post->title }}" loading="lazy" class="w-16 h-12 rounded-lg object-cover shrink-0 mt-0.5">
                @endif
                <div class="min-w-0">
                    <p class="text-xs text-slate-500">{{ $post->published_at?->format('d M Y') }} &bull; {{ ucfirst(str_replace('_', ' ', $post->category)) }}</p>
                    <p class="text-sm font-bold text-[#0F172A] mt-0.5 line-clamp-2">{{ $post->title }}</p>
                </div>
            </a>
        @empty
            <p class="text-sm text-slate-500 py-4">Official announcements will appear here once published by ABSID.</p>
        @endforelse
    </div>

    @endif
    @if(in_array($sectionId,[5,12]))
    <div class="bg-white rounded-2xl border border-slate-200 p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-bold text-[#0F172A]">Technical &amp; Safety Resources</h2>
            <a href="{{ route('resources.index') }}" class="text-xs font-semibold text-[#14532D] hover:underline">Browse library</a>
        </div>
        @forelse($featuredResources as $res)
            <a href="{{ route('resources.show', $res->slug) }}" class="block py-3 border-b border-slate-100 last:border-0 hover:bg-slate-50 rounded-lg px-2 -mx-2 transition">
                <p class="text-xs font-semibold text-[#14532D]">{{ $res->category?->name }}</p>
                <p class="text-sm font-bold text-[#0F172A] mt-0.5">{{ $res->title }}</p>
            </a>
        @empty
            <p class="text-sm text-slate-500 py-4">Reviewed solar installation and safety guides will be published here.</p>
        @endforelse
    </div>
    @endif
</section>

@break
@case(6)
{{-- Featured Directory Members (shown only when approved listings exist) --}}
@if($featuredListings->isNotEmpty())
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-16">
    <div class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-extrabold text-[#0F172A]">Featured Registered Members</h2>
        <a href="{{ route('directory.index') }}" class="text-sm font-semibold text-[#14532D] hover:underline">Explore Directory</a>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @foreach($featuredListings as $listing)
            <a href="{{ route('directory.show', $listing->member) }}" class="bg-white rounded-2xl border border-slate-200 p-6 hover:border-[#16A34A] transition">
                <span class="text-xs font-semibold text-[#14532D]">{{ $listing->member->category->name }}</span>
                <h3 class="text-lg font-bold text-[#0F172A] mt-1">{{ $listing->business_name ?: $listing->member->display_name }}</h3>
                <p class="text-xs text-slate-500 mt-1">{{ $listing->state }}{{ $listing->lga ? ', '.$listing->lga : '' }}</p>
            </a>
        @endforeach
    </div>
</section>
@endif

@break
@case(7)
{{-- Approved Partners (shown only when officially approved partners exist) --}}
@if($partners->isNotEmpty())
<section class="bg-white border-y border-slate-200 py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-[#0F172A]">Approved Stakeholders &amp; Partners</h2>
            <a href="{{ route('partners.index') }}" class="text-sm font-semibold text-[#14532D] hover:underline">View all</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach($partners as $partner)
                <div class="rounded-xl border border-slate-200 p-4 text-center">
                    <p class="text-sm font-bold text-[#0F172A]">{{ $partner->name }}</p>
                    <p class="text-[11px] text-slate-500 mt-1">{{ ucfirst(str_replace('_', ' ', $partner->category)) }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@break
@case(8)
{{-- FAQs --}}
<section class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <h2 class="text-2xl font-extrabold text-[#0F172A] text-center mb-8">Frequently Asked Questions</h2>
    <div class="space-y-3" x-data="{ openFaq: 0 }">
        @foreach($faqs as $idx => $faq)
            <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                <button type="button" @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}"
                        class="w-full px-5 py-4 text-left flex items-center justify-between gap-4 font-semibold text-sm text-[#0F172A] hover:bg-slate-50">
                    <span>{{ $faq->question }}</span>
                    <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 shrink-0 transition" :class="openFaq === {{ $idx }} ? 'rotate-180' : ''"></i>
                </button>
                <div x-show="openFaq === {{ $idx }}" x-cloak class="px-5 pb-4 text-sm text-slate-600 leading-relaxed border-t border-slate-100 pt-3">
                    {!! app(\App\Services\Security\HtmlSanitizerService::class)->sanitize($faq->answer) !!}
                </div>
            </div>
        @endforeach
    </div>
</section>
@break
@case(9)
@case(13)
@case(14)
@case(15)
@case(16)
@php
    [$label,$destination]=match($sectionId){
        9=>['About ABSID','about'],13=>['Photo gallery','gallery.index'],14=>['Public safety awareness','news.index'],
        15=>['Apply for membership','register'],16=>['Contact ABSID','contact.show']
    };
@endphp
<section class="mx-auto max-w-5xl px-6 py-8">
    <h2 class="text-xl font-bold text-green-900"><a class="underline" href="{{ route($destination) }}">{{ $label }}</a></h2>
    @if($sectionId===9)<p>The Association of Benue Solar Installers and Dealers is a professional, non-profit and non-partisan association.</p>@endif
    @if($sectionId===14)
        @foreach(\App\Models\Post::published()->where('category','safety_campaign')->latest('published_at')->limit(3)->get() as $notice)
            <a class="block py-2 underline" href="{{ route('news.show',$notice->slug) }}">{{ $notice->title }}</a>
        @endforeach
    @endif
    @if($sectionId===13)
        <div class="grid gap-4 sm:grid-cols-3">
        @foreach(\App\Models\MediaItem::inGallery()->where('mime','like','image/%')->latest()->limit(3)->get() as $photo)
            <img class="w-full rounded-lg" loading="lazy" alt="{{ $photo->alt_text }}" src="{{ route('media.file',$photo) }}">
        @endforeach
        </div>
    @endif
    @if($sectionId===16 && $absidBrand['contact_approved'])
        <div class="mt-3 grid gap-3 sm:grid-cols-3 text-sm text-slate-700">
            @if($absidBrand['contact_address'])<div class="rounded-xl border border-slate-200 bg-white p-4"><strong class="block text-xs uppercase text-[#14532D] mb-1">Office Address</strong>{{ $absidBrand['contact_address'] }}</div>@endif
            @if($absidBrand['contact_phone'])<div class="rounded-xl border border-slate-200 bg-white p-4"><strong class="block text-xs uppercase text-[#14532D] mb-1">Telephone</strong>{{ $absidBrand['contact_phone'] }}</div>@endif
            @if($absidBrand['contact_email'])<div class="rounded-xl border border-slate-200 bg-white p-4"><strong class="block text-xs uppercase text-[#14532D] mb-1">Email</strong><a class="underline text-[#14532D]" href="mailto:{{ $absidBrand['contact_email'] }}">{{ $absidBrand['contact_email'] }}</a></div>@endif
        </div>
    @endif
</section>
@break
@endswitch
@endforeach
@endsection
