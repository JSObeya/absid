@extends('layouts.dashboard')
@section('title', 'Honorary Nominations — ABSID Admin')
@section('page_title', 'Honorary Membership Nominations & Conferral')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @can('applications.nominate_honorary')
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 h-fit">
            <h2 class="font-bold text-base mb-1">Initiate Honorary Nomination</h2>
            <p class="text-xs text-slate-500 mb-4">Honorary Membership cannot be self-registered. It requires nomination, ₦5,000 application fee, 2 endorsements, Council review, General Body conferral, and ₦10,000 registration fee.</p>
            <form method="POST" action="{{ route('admin.honorary.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Select Nominee Account</label>
                    <select name="nominee_user_id" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                        @foreach($users as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Citation</label>
                    <textarea name="citation" rows="3" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Exceptional Service Justification</label>
                    <textarea name="service_justification" rows="3" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#14532D] text-white font-semibold py-2.5 text-sm">Create Nomination</button>
            </form>
        </div>
    @endcan

    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Honorary Membership Nominations</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            @forelse($nominations as $nom)
                <div class="py-3 flex items-center justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $nom->user->name }} <span class="font-mono text-xs text-slate-500">({{ $nom->reference }})</span></p>
                        <p class="text-xs text-slate-500">Status: <strong>{{ $nom->status->label() }}</strong></p>
                    </div>
                    <a href="{{ route('admin.applications.show', $nom) }}" class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 text-xs font-semibold">Manage</a>
                </div>
            @empty
                <p class="text-sm text-slate-500">No honorary nominations initiated yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
