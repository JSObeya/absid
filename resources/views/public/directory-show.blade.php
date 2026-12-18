@extends('layouts.public')
@section('title', ($listing->business_name ?: $member->display_name).' — ABSID Member Directory')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <a href="{{ route('directory.index') }}" class="text-sm font-medium text-[#14532D] hover:underline">&larr; Back to Directory</a>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-7">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="rounded-full bg-emerald-50 text-[#14532D] px-3 py-1 text-xs font-bold">{{ $member->category->name }}</span>
                    <span class="rounded-full bg-slate-100 text-slate-700 px-3 py-1 text-xs font-mono">{{ $member->registration_number }}</span>
                    <span class="rounded-full bg-emerald-600 text-white px-2.5 py-0.5 text-xs font-semibold">Verified Active Member</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[#0F172A]">{{ $listing->business_name ?: $member->display_name }}</h1>
                @if($listing->business_name && $listing->business_name !== $member->display_name)
                    <p class="text-sm text-slate-600 mt-1">Registered Member: {{ $member->display_name }}</p>
                @endif
                @if($listing->state)
                    <p class="text-sm text-slate-500 mt-2">Location: {{ $listing->state }}{{ $listing->lga ? ', '.$listing->lga : '' }}</p>
                @endif

                @if($listing->bio)
                    <div class="mt-6">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-2">Professional Profile</h2>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $listing->bio }}</p>
                    </div>
                @endif

                @if($listing->services_offered)
                    <div class="mt-6">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-2">Services Offered</h2>
                        <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $listing->services_offered }}</p>
                    </div>
                @endif

                @if($member->specializations->isNotEmpty())
                    <div class="mt-6">
                        <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-2">Specializations</h2>
                        <div class="flex flex-wrap gap-2">
                            @foreach($member->specializations as $sp)
                                <span class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $sp->name }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-6">
            @if($listing->business_phone || $listing->business_email || $listing->website_url)
                <div class="bg-white rounded-2xl border border-slate-200 p-6">
                    <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-3">Approved Business Contact</h2>
                    <dl class="space-y-2 text-sm">
                        @if($listing->business_phone)<div><dt class="text-xs text-slate-500">Phone</dt><dd class="font-medium">{{ $listing->business_phone }}</dd></div>@endif
                        @if($listing->business_email)<div><dt class="text-xs text-slate-500">Email</dt><dd class="font-medium">{{ $listing->business_email }}</dd></div>@endif
                        @if($listing->website_url)<div><dt class="text-xs text-slate-500">Website</dt><dd><a href="{{ $listing->website_url }}" target="_blank" rel="noopener noreferrer" class="text-[#14532D] underline break-all">{{ $listing->website_url }}</a></dd></div>@endif
                    </dl>
                </div>
            @endif

            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <h2 class="text-base font-bold text-[#0F172A] mb-1">Send a Public Enquiry</h2>
                <p class="text-xs text-slate-500 mb-4">Enquiries are logged via ABSID without exposing private member contact details.</p>
                <form method="POST" action="{{ route('directory.enquiry', $member) }}" class="space-y-3">
                    @csrf
                    <input type="text" name="name" required placeholder="Your full name" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input type="email" name="email" required placeholder="Your email" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input type="text" name="phone" placeholder="Phone (optional)" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <input type="text" name="subject" required placeholder="Subject" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                    <textarea name="message" rows="3" required placeholder="Describe your solar enquiry..." class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                    <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm transition">
                        Submit Enquiry
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
