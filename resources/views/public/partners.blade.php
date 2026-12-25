@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Stakeholders & Partnerships — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Approved stakeholders and institutional partners of ABSID.'))

@section('content')
<div class="bg-[#0F172A] text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold">{{ $cmsPage?->title ?: 'Stakeholders & Partnerships' }}</h1>
        <p class="text-slate-300 mt-2 text-sm max-w-2xl">
            {{ $cmsPage?->excerpt ?: 'Promoting collaboration between the solar industry, regulators, professional bodies, financial institutions, Government, and academia. Only formally approved partnerships are displayed below.' }}
        </p>
    </div>
</div>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
        <div class="mb-8 bg-white rounded-2xl border border-slate-200 p-6 prose-absid">
            {!! $cmsPage->sanitizedBody() !!}
        </div>
    @endif
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($partners as $partner)
            <div class="bg-white rounded-2xl border border-slate-200 p-6">
                <span class="text-xs font-bold uppercase text-[#16A34A]">{{ str_replace('_', ' ', $partner->category) }}</span>
                <h2 class="text-lg font-bold text-[#0F172A] mt-1">{{ $partner->name }}</h2>
                @if($partner->description)<p class="text-sm text-slate-600 mt-2">{{ $partner->description }}</p>@endif
                @if($partner->website_url)
                    <a href="{{ $partner->website_url }}" target="_blank" rel="noopener noreferrer" class="inline-block mt-3 text-xs font-semibold text-[#14532D] underline">Visit website &rarr;</a>
                @endif
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-600">
                Approved partnerships and stakeholder collaborations will be listed here once officially ratified and published.
            </div>
        @endforelse
    </div>
</div>
@endsection
