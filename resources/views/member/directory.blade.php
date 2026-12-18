@extends('layouts.dashboard')
@section('title', 'Public Directory Profile — ABSID')
@section('page_title', 'Public Professional Directory Settings')

@section('content')
<div class="max-w-3xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
    <div class="mb-5 flex items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-bold">Manage Public Directory Listing</h2>
            <p class="text-xs text-slate-500 mt-0.5">Public listing is completely voluntary (NDPA 2023 consent). Significant edits require administrative approval.</p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-bold bg-slate-100 dark:bg-slate-800">
            Status: {{ ucfirst(str_replace('_', ' ', $listing->approval_status ?? 'draft')) }}
        </span>
    </div>

    <form method="POST" action="{{ route('member.directory.update') }}" class="space-y-4">
        @csrf
        <label class="flex items-start gap-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 p-4 text-sm">
            <input type="checkbox" name="consent_given" value="1" @checked(old('consent_given', $listing->consent_given)) class="mt-0.5 text-[#14532D]">
            <span><strong>Public Directory Consent:</strong> I consent to publish the professional profile details below in the public ABSID Member Directory. I understand I may withdraw consent at any time.</span>
        </label>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1">Business / Trading Name</label>
                <input type="text" name="business_name" value="{{ old('business_name', $listing->business_name) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Website URL</label>
                <input type="url" name="website_url" value="{{ old('website_url', $listing->website_url) }}" placeholder="https://..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">State</label>
                <input type="text" name="state" value="{{ old('state', $listing->state ?? $member->state) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">LGA</label>
                <input type="text" name="lga" value="{{ old('lga', $listing->lga ?? $member->lga) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Public Business Phone (Optional)</label>
                <input type="text" name="business_phone" value="{{ old('business_phone', $listing->business_phone) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Public Business Email (Optional)</label>
                <input type="email" name="business_email" value="{{ old('business_email', $listing->business_email) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Specializations</label>
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                @foreach($specializations as $sp)
                    <label class="flex items-center gap-2 text-xs rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-2">
                        <input type="checkbox" name="specializations[]" value="{{ $sp->id }}" @checked(in_array($sp->id, old('specializations', $selectedSpecs)))>
                        <span>{{ $sp->name }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Professional Biography</label>
            <textarea name="bio" rows="3" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('bio', $listing->bio) }}</textarea>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1">Services Offered</label>
            <textarea name="services_offered" rows="3" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('services_offered', $listing->services_offered) }}</textarea>
        </div>

        <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-6 py-2.5 text-sm transition">
            Save Directory Preferences
        </button>
    </form>
</div>
@endsection
