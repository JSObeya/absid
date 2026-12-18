@extends('layouts.dashboard')
@section('title', 'Support Requests — ABSID')
@section('page_title', 'Support Requests')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="text-lg font-bold mb-4">New Support Request</h2>
        <form method="POST" action="{{ route('member.support.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1">Subject</label>
                <input type="text" name="subject" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Message</label>
                <textarea name="message" rows="4" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm"></textarea>
            </div>
            <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-5 py-2.5 text-sm">Submit Ticket</button>
        </form>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="text-lg font-bold mb-4">My Support Tickets</h2>
        @forelse($tickets as $t)
            <div class="py-3 border-b border-slate-100 dark:border-slate-800 last:border-0 text-sm">
                <p class="font-bold">{{ $t->subject }} <span class="font-mono text-xs text-slate-500">({{ $t->reference }})</span></p>
                <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">{{ $t->message }}</p>
                @if($t->admin_reply)
                    <div class="mt-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 p-2.5 text-xs">
                        <strong>Secretariat Reply:</strong> {{ $t->admin_reply }}
                    </div>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">No support requests submitted.</p>
        @endforelse
    </div>
</div>
@endsection
