@extends('layouts.dashboard')
@section('title', 'My Training & Attendance — ABSID')
@section('page_title', 'Training Records & Attendance')

@section('content')
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold">My Registered Training Programmes</h2>
        <a href="{{ route('training.index') }}" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">Browse upcoming programmes</a>
    </div>
    <div class="divide-y divide-slate-200 dark:divide-slate-800">
        @forelse($registrations as $reg)
            <div class="py-3.5 flex flex-wrap items-center justify-between gap-3 text-sm">
                <div>
                    <p class="font-bold">{{ $reg->programme->title }}</p>
                    <p class="text-xs text-slate-500">{{ $reg->programme->starts_at->timezone('Africa/Lagos')->format('d M Y') }} &bull; Status: <strong>{{ ucfirst($reg->status) }}</strong></p>
                </div>
                @if($reg->status === 'attended' && $reg->certificate_number)
                    <a href="{{ route('member.training.certificate', $reg) }}" class="rounded-lg bg-[#14532D] text-white px-3.5 py-1.5 text-xs font-semibold">
                        Download Participation Certificate
                    </a>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500 py-4">You have not registered for any ABSID training programmes yet.</p>
        @endforelse
    </div>
</div>
@endsection
