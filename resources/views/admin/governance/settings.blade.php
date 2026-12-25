@extends('layouts.dashboard')
@section('title', 'System Settings — ABSID Admin')
@section('page_title', 'Association Branding, Contact & Governance Settings')

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="max-w-4xl bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-6">
    @csrf
    <div>
        <h2 class="font-bold text-base mb-3">Branding &amp; Public Hero</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium mb-1">Homepage Hero Headline</label>
                <input type="text" name="hero_headline" value="{{ $settings['hero_headline']->value ?? '' }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium mb-1">Official Association Logo (PNG/JPG/WEBP, max 2MB)</label>
                <input type="file" name="brand_logo" accept=".png,.jpg,.jpeg,.webp" class="w-full text-xs">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Primary Color (Forest Green)</label>
                <input type="text" name="brand_primary_color" value="{{ $settings['brand_primary_color']->value ?? '#14532D' }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 font-mono">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Secondary Color (Energy Green)</label>
                <input type="text" name="brand_secondary_color" value="{{ $settings['brand_secondary_color']->value ?? '#16A34A' }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 font-mono">
            </div>
        </div>
    </div>

    <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
        <h2 class="font-bold text-base mb-1">Official Vision, Mission &amp; Objectives</h2>
        <p class="text-xs text-slate-500 mb-3">Displayed across the Homepage and About ABSID page. Update only when formally amended by the Association.</p>
        @php
            $objectivesRaw = $settings['org_objectives']->value ?? '[]';
            $objectivesList = is_string($objectivesRaw) ? (json_decode($objectivesRaw, true) ?: []) : (is_array($objectivesRaw) ? $objectivesRaw : []);
        @endphp
        <div class="space-y-3 text-sm">
            <div>
                <label for="org_vision" class="block text-xs font-medium mb-1">Vision</label>
                <textarea id="org_vision" name="org_vision" rows="2" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">{{ old('org_vision', $settings['org_vision']->value ?? '') }}</textarea>
            </div>
            <div>
                <label for="org_mission" class="block text-xs font-medium mb-1">Mission</label>
                <textarea id="org_mission" name="org_mission" rows="2" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">{{ old('org_mission', $settings['org_mission']->value ?? '') }}</textarea>
            </div>
            <div>
                <label for="org_objectives_text" class="block text-xs font-medium mb-1">Objectives (one objective per line)</label>
                <textarea id="org_objectives_text" name="org_objectives_text" rows="7" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">{{ old('org_objectives_text', implode("\n", $objectivesList)) }}</textarea>
            </div>
        </div>
    </div>

    <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
        <h2 class="font-bold text-base mb-1">Official Contact Information</h2>
        <p class="text-xs text-slate-500 mb-3">Hidden from public display until populated and explicitly approved below.</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <input type="text" name="contact_address" value="{{ $settings['contact_address']->value ?? '' }}" placeholder="Official Office Address" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">
            <input type="email" name="contact_email" value="{{ $settings['contact_email']->value ?? '' }}" placeholder="Official Email (e.g. info@absid.org)" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">
            <input type="text" name="contact_phone" value="{{ $settings['contact_phone']->value ?? '' }}" placeholder="Official Phone Number" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">
            <input type="text" name="contact_hours" value="{{ $settings['contact_hours']->value ?? '' }}" placeholder="Office Hours" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">
            <label class="sm:col-span-2 flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="contact_approved" value="1" @checked(($settings['contact_approved']->value ?? '0') === '1')>
                Approve &amp; display official contact details on the public website
            </label>
        </div>
    </div>

    <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
        <h2 class="font-bold text-base mb-3">Governance, Registration Format &amp; Bank Transfer Instructions</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
            <div>
                <label class="block text-xs font-medium mb-1">Registration Number Format (must include <code>{SEQ}</code>)</label>
                <input type="text" name="reg_number_format" value="{{ old('reg_number_format', $settings['reg_number_format']->value ?? 'ABSID/{CODE}/{YYYY}/{SEQ}') }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 font-mono">
                <p class="text-[11px] text-slate-500 mt-1">Allowed placeholders: <code>{CODE}</code>, <code>{YYYY}</code>, <code>{SEQ}</code>. Existing member numbers are never altered.</p>
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Official Bank Name (Manual Transfers)</label>
                <input type="text" name="bank_name" value="{{ $settings['bank_name']->value ?? '' }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Official Bank Account Name</label>
                <input type="text" name="bank_account_name" value="{{ $settings['bank_account_name']->value ?? '' }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">
            </div>
            <div>
                <label class="block text-xs font-medium mb-1">Official Bank Account Number</label>
                <input type="text" name="bank_account_number" value="{{ $settings['bank_account_number']->value ?? '' }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 font-mono">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium mb-1">Manual Bank Transfer Instructions (Shown to Applicants)</label>
                <textarea name="bank_instructions" rows="2" placeholder="e.g. Include your Invoice Number or Full Name as narration and upload your payment receipt for Finance Officer verification." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2">{{ $settings['bank_instructions']->value ?? '' }}</textarea>
            </div>
            <label class="sm:col-span-2 flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="electronic_endorsement_approved" value="1" @checked(($settings['electronic_endorsement_approved']->value ?? '1') === '1')>
                Allow approved electronic executive endorsement acknowledgements (in addition to uploaded signed documents)
            </label>
            <label class="sm:col-span-2 flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="require_signatory_asset" value="1" @checked(($settings['require_signatory_asset']->value ?? '0') === '1')>
                Require uploaded private signature asset on approved signatories before issuing Certificates &amp; ID Cards
            </label>
            <label class="sm:col-span-2 flex items-center gap-2 text-xs font-semibold">
                <input type="checkbox" name="welfare_enabled" value="1" @checked(($settings['welfare_enabled']->value ?? '0') === '1')>
                Enable production Member Welfare case submissions (enable only after formal welfare policy approval)
            </label>
        </div>
    </div>

    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-bold px-6 py-2.5 text-sm">
        Save System Settings
    </button>
</form>
@endsection
