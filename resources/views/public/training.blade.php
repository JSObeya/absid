@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Training, Workshops & Events — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'ABSID installer training and solar workshops.'))

@section('content')
<div class="bg-[#0F172A] text-white py-12">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h1 class="text-3xl font-extrabold">{{ $cmsPage?->title ?: 'Training, Refresher Courses & Events' }}</h1>
        <p class="text-slate-300 mt-2 text-sm max-w-2xl">
            {{ $cmsPage?->excerpt ?: 'Routine installer training, technical workshops, safety awareness sessions, and mentorship programmes promoting safe, competent solar deployment.' }}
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
        @forelse($programmes as $prog)
            <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col justify-between shadow-xs">
                <div>
                    <div class="flex items-center justify-between gap-2 mb-3">
                        <span class="rounded-full bg-emerald-50 text-[#14532D] px-2.5 py-0.5 text-xs font-bold">{{ ucfirst(str_replace('_', ' ', $prog->type)) }}</span>
                        <span class="text-xs font-semibold text-slate-600">{{ $prog->is_paid ? \App\Models\MembershipFeeSchedule::formatNgn($prog->fee_kobo) : 'Free' }}</span>
                    </div>
                    <h2 class="text-lg font-bold text-[#0F172A]">{{ $prog->title }}</h2>
                    <p class="text-xs text-[#16A34A] font-semibold mt-1">{{ $prog->starts_at->timezone('Africa/Lagos')->format('d M Y, g:i A') }} WAT</p>
                    <p class="text-xs text-slate-500 mt-0.5">{{ $prog->is_online ? 'Online Session' : ($prog->venue ?: 'Venue TBA') }}</p>
                    @if($prog->summary)
                        <p class="text-sm text-slate-600 mt-3">{{ $prog->summary }}</p>
                    @endif
                </div>
                <div class="mt-5 pt-4 border-t border-slate-100">
                    <a href="{{ route('training.show', $prog->slug) }}" class="text-sm font-semibold text-[#14532D] hover:underline">
                        View Details &amp; Register &rarr;
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center text-slate-600">
                No training programmes or events have been published yet.
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $programmes->links() }}</div>
</div>
@endsection
