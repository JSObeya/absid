@extends('layouts.dashboard')
@section('title', 'Partnerships & Stakeholders — ABSID Admin')
@section('page_title', 'Stakeholders & Partnership Management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @can('partners.manage')
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 h-fit">
            <h2 class="font-bold text-base mb-4">Add Stakeholder / Partner</h2>
            <form method="POST" action="{{ route('admin.partners.store') }}" class="space-y-3 text-xs">
                @csrf
                <input type="text" name="name" required placeholder="Organization Name" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <select name="category" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                    <option value="government">Government Institution</option>
                    <option value="regulator">Industry Regulator</option>
                    <option value="professional_body">Professional Body</option>
                    <option value="business">Renewable Energy Business</option>
                    <option value="financial">Financial Institution</option>
                    <option value="academic">Academic Institution</option>
                    <option value="training">Training Organization</option>
                    <option value="development">Development Partner</option>
                </select>
                <input type="text" name="contact_person" placeholder="Contact Person" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <input type="email" name="contact_email" placeholder="Contact Email" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <input type="url" name="website_url" placeholder="Website URL" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                <textarea name="description" rows="3" placeholder="Collaboration scope" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
                <button type="submit" class="w-full rounded-xl bg-[#14532D] text-white font-semibold py-2.5 text-sm">Save Draft Partner</button>
            </form>
        </div>
    @endcan

    <div class="lg:col-span-2 bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Partnerships</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            @forelse($partners as $p)
                <div class="py-3 space-y-2">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold">{{ $p->name }}</p>
                            <p class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $p->category)) }} &bull; {{ $p->is_public ? 'Approved Public' : 'Draft / Private' }} &bull; {{ $p->activities->count() }} activity(ies)</p>
                        </div>
                        @if(!$p->is_public && auth()->user()->can('partners.approve_public'))
                            <form method="POST" action="{{ route('admin.partners.approve', $p) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-emerald-600 text-white px-3 py-1.5 text-xs font-semibold">Approve Public</button>
                            </form>
                        @endif
                    </div>
                    @can('partners.manage')
                        <details class="text-xs">
                            <summary class="cursor-pointer font-semibold text-[#14532D] dark:text-emerald-400">Log Collaboration Activity / MOU</summary>
                            <form method="POST" action="{{ route('admin.partners.activities.store', $p) }}" enctype="multipart/form-data" class="mt-2 grid grid-cols-1 sm:grid-cols-4 gap-2">
                                @csrf
                                <input type="text" name="title" required placeholder="Activity / MOU Title" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5">
                                <input type="text" name="activity_type" value="engagement" required class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5">
                                <input type="date" name="activity_date" value="{{ now()->toDateString() }}" required class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5">
                                <button type="submit" class="rounded-lg bg-[#14532D] text-white font-semibold py-1.5">Record</button>
                            </form>
                        </details>
                    @endcan
                </div>
            @empty
                <p class="text-sm text-slate-500">No partnerships recorded yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $partners->links() }}</div>
    </div>
</div>
@endsection
