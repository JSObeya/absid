@extends('layouts.public')
@section('title', $programme->title.' — ABSID Training & Events')

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <a href="{{ route('training.index') }}" class="text-sm font-medium text-[#14532D] hover:underline">&larr; All Training &amp; Events</a>

    <div class="mt-6 grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-7">
            <span class="rounded-full bg-emerald-50 text-[#14532D] px-3 py-1 text-xs font-bold">{{ ucfirst(str_replace('_', ' ', $programme->type)) }}</span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0F172A] mt-3">{{ $programme->title }}</h1>

            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-xl bg-slate-50 border border-slate-200 p-4 text-xs">
                <div><span class="text-slate-500 block">Date &amp; Time</span><strong class="text-slate-900">{{ $programme->starts_at->timezone('Africa/Lagos')->format('d M Y, g:i A') }} WAT</strong></div>
                <div><span class="text-slate-500 block">Venue</span><strong class="text-slate-900">{{ $programme->is_online ? 'Online' : ($programme->venue ?: 'TBA') }}</strong></div>
                <div><span class="text-slate-500 block">Instructor</span><strong class="text-slate-900">{{ $programme->instructor_name ?: 'ABSID Technical Faculty' }}</strong></div>
                <div><span class="text-slate-500 block">Capacity</span><strong class="text-slate-900">{{ $programme->capacity ? "{$activeCount} / {$programme->capacity} registered" : 'Open capacity' }}</strong></div>
            </div>

            <div class="mt-6 prose-absid text-sm">
                {!! app(\App\Services\Security\HtmlSanitizerService::class)->sanitize($programme->description ?: '<p>'.e($programme->summary).'</p>') !!}
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 h-fit">
            <h2 class="text-lg font-bold text-[#0F172A]">{{ $programme->isFull() ? 'Join Waiting List' : 'Register to Attend' }}</h2>
            <p class="text-xs text-slate-600 mt-1 mb-4">
                {{ $programme->is_paid ? 'Approved fee: '.\App\Models\MembershipFeeSchedule::formatNgn($programme->fee_kobo) : 'Free attendance' }}
                @if($programme->members_only) &bull; Active ABSID Members Only @endif
            </p>
            <form method="POST" action="{{ route('training.register', $programme) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Full Name</label>
                    <input type="text" name="participant_name" value="{{ old('participant_name', auth()->user()?->name) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Email Address</label>
                    <input type="email" name="participant_email" value="{{ old('participant_email', auth()->user()?->email) }}" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700 mb-1">Phone Number</label>
                    <input type="text" name="participant_phone" value="{{ old('participant_phone', auth()->user()?->phone) }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm transition">
                    {{ $programme->isFull() ? 'Join Waiting List' : 'Confirm Registration' }}
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
