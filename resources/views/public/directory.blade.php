@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Professional Member Directory — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Search verified ABSID members.'))

@section('content')
<div class="bg-[#0F172A] text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold">{{ $cmsPage?->title ?: 'Professional Member Directory' }}</h1>
        <p class="text-slate-300 mt-2 text-sm max-w-2xl">
            {{ $cmsPage?->excerpt ?: 'Search verified ABSID members who have explicitly opted into public listing and received administrative listing approval.' }}
        </p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
    <form method="GET" action="{{ route('directory.index') }}" class="bg-white rounded-2xl border border-slate-200 p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search name, business, or services..." class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        <select name="category" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <option value="">All Categories</option>
            @foreach($categories as $cat)
                <option value="{{ $cat->slug }}" @selected(request('category') === $cat->slug)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="specialization" class="rounded-xl border border-slate-300 px-3 py-2 text-sm">
            <option value="">All Specializations</option>
            @foreach($specializations as $spec)
                <option value="{{ $spec->slug }}" @selected(request('specialization') === $spec->slug)>{{ $spec->name }}</option>
            @endforeach
        </select>
        <input type="text" name="state" value="{{ request('state') }}" placeholder="State (e.g. Benue)" class="rounded-xl border border-slate-300 px-3.5 py-2 text-sm">
        <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-4 py-2 text-sm transition">
            Filter Directory
        </button>
    </form>

    <div class="rounded-xl bg-slate-100 border border-slate-200 px-4 py-3 text-xs text-slate-700 prose-absid">
        @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
            {!! $cmsPage->sanitizedBody() !!}
        @else
            <strong>Directory Notice:</strong> Listings confirm active ABSID membership standing. Clients should independently confirm project-specific licensing, technical qualifications, and commercial terms with practitioners.
        @endif
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($listings as $listing)
            <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col justify-between shadow-xs hover:border-[#16A34A] transition">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="rounded-full bg-emerald-50 text-[#14532D] px-2.5 py-0.5 text-xs font-bold">{{ $listing->member->category->name }}</span>
                        <span class="font-mono text-[11px] text-slate-500">{{ $listing->member->registration_number }}</span>
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A]">{{ $listing->business_name ?: $listing->member->display_name }}</h2>
                    @if($listing->state)
                        <p class="text-xs text-slate-500 mt-1">{{ $listing->state }}{{ $listing->lga ? ' • '.$listing->lga : '' }}</p>
                    @endif
                    @if($listing->bio)
                        <p class="text-sm text-slate-600 mt-3 line-clamp-3">{{ $listing->bio }}</p>
                    @endif
                    @if($listing->member->specializations->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach($listing->member->specializations->take(4) as $sp)
                                <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-700">{{ $sp->name }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
                <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between">
                    <a href="{{ route('directory.show', $listing->member) }}" class="text-sm font-semibold text-[#14532D] hover:underline">
                        View Profile &amp; Enquire &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center">
                <p class="font-semibold text-slate-700">No approved directory listings match your filter yet.</p>
                <p class="text-sm text-slate-500 mt-1">Registered ABSID members can opt into the public directory from their Member Dashboard.</p>
            </div>
        @endforelse
    </div>

    <div>{{ $listings->links() }}</div>
</div>
@endsection
