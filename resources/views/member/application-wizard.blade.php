@extends('layouts.dashboard')
@section('title', 'Official Membership Application Form — ABSID')
@section('page_title', 'Membership Application Form: '.$application->reference)

@section('content')
@php
    $natureSelected = old('nature_of_work', is_array($profile?->nature_of_work) ? $profile->nature_of_work : []);
    $reasonsSelected = old('membership_reasons', is_array($profile?->membership_reasons) ? $profile->membership_reasons : []);
    $contribSelected = old('contribution_areas', is_array($profile?->contribution_areas) ? $profile->contribution_areas : []);
    $wizardConfig = [
        'initialStep' => $initialStep ?? 1,
        'lastFocusedField' => $lastFocusedField ?? '',
        'canEdit' => (bool) $canEdit,
        'autosaveUrl' => route('member.application.autosave', $application),
        'storageKey' => 'absid_app_draft_'.$application->id.'_u'.auth()->id(),
        'serverSavedAtIso' => $profile?->last_saved_at?->toIso8601String() ?? '',
        'initialSavedText' => $profile?->last_saved_at ? $profile->last_saved_at->timezone('Africa/Lagos')->format('d M Y, g:i A').' WAT' : '',
        'stepLabels' => \App\Models\ApplicantProfile::FORM_STEP_LABELS,
    ];
@endphp

<div x-data="absidApplicationWizard(@js($wizardConfig))" class="space-y-6">
    {{-- Official ABSID Form Header Banner --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-4">
            <div class="flex items-center gap-3.5">
                <img src="{{ $absidBrand['logo_url'] }}" alt="ABSID Official Logo" class="h-12 w-12 object-contain shrink-0">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wider text-[#16A34A]">Association of Benue Solar Installers and Dealers (ABSID)</p>
                    <h2 class="text-lg font-extrabold text-[#0F172A] dark:text-white leading-tight">MEMBERSHIP APPLICATION FORM</h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Ref: <strong class="font-mono">{{ $application->reference }}</strong> &bull;
                        Category: <strong>{{ $application->category->name }}</strong> &bull;
                        Status: <strong>{{ $application->status->label() }}</strong> (Rev {{ $application->current_revision }})
                    </p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if($canEdit)
                    <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-semibold"
                          :class="{
                              'bg-emerald-50 text-[#14532D] dark:bg-emerald-950/50 dark:text-emerald-300': saveStatus === 'saved',
                              'bg-amber-50 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300': saveStatus === 'saving' || saveStatus === 'offline',
                              'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300': saveStatus === 'idle'
                          }">
                        <span x-show="saveStatus === 'saving'">Saving progress...</span>
                        <span x-show="saveStatus === 'saved'" x-text="lastSavedText ? 'Auto-saved • ' + lastSavedText : 'Progress saved'"></span>
                        <span x-show="saveStatus === 'offline'">Saved locally (syncs automatically)</span>
                        <span x-show="saveStatus === 'idle'">Auto-save active</span>
                    </span>
                @endif
                <a href="{{ route('member.application.pdf', $application) }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                    <i data-lucide="file-down" class="w-4 h-4 text-[#14532D] dark:text-emerald-400"></i>
                    Download Fillable / Printable PDF
                </a>
            </div>
        </div>

        <div x-show="resumedBanner" x-cloak class="rounded-xl border border-emerald-200 bg-emerald-50/70 dark:bg-emerald-950/30 dark:border-emerald-800 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs text-emerald-900 dark:text-emerald-200">
            <span>
                <strong>Resumed where you left off:</strong> <span x-text="currentStepLabel()"></span>
                <template x-if="lastSavedText"><span> &bull; Last saved <span x-text="lastSavedText"></span></span></template>
                <template x-if="resumedFromOffline"><span> &bull; Restored unsynced browser edits</span></template>
            </span>
            <button type="button" @click="resumedBanner = false" class="font-semibold underline">Dismiss</button>
        </div>

        <p class="text-xs text-slate-600 dark:text-slate-400">
            Your progress saves automatically as you type or switch sections, so you can leave anytime and return right where you left off. Fields marked <strong>*</strong> are required.
        </p>

        <div class="flex flex-wrap gap-2 text-xs font-semibold">
            @foreach(\App\Models\ApplicantProfile::FORM_STEP_LABELS as $num => $label)
                <button type="button" @click="goToStep({{ $num }})"
                        :class="step === {{ $num }} ? 'bg-[#14532D] text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                        class="rounded-xl px-3.5 py-2 transition">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Sections A, B, C & D: Draft Save Form --}}
    <form x-ref="draftForm" method="POST" action="{{ route('member.application.draft', $application) }}" enctype="multipart/form-data"
          @focusin="trackFocus($event)" @input="onFieldChange($event)" @change="onFieldChange($event)" @submit="clearLocalDraft()" class="space-y-6">
        @csrf
        <input type="hidden" name="_official_form_fields" value="1">
        <input type="hidden" name="last_step" :value="step">
        <input type="hidden" name="last_focused_field" :value="lastFocusedField">

        {{-- SECTION A: PERSONAL INFORMATION --}}
        <div x-show="step === 1" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h3 class="text-base font-extrabold uppercase tracking-wide text-[#14532D] dark:text-emerald-400">A. Personal Information</h3>
                <p class="text-xs text-slate-500 mt-0.5">Please complete in clear BLOCK LETTERS where applicable.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Applicant Type</label>
                    <select name="applicant_type" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                        <option value="individual" @selected(old('applicant_type', $application->applicant_type) === 'individual')>Individual</option>
                        <option value="business" @selected(old('applicant_type', $application->applicant_type) === 'business')>Corporate / Business Entity</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Applicant’s Full Name *</label>
                    <input type="text" name="full_name" @disabled(!$canEdit) value="{{ old('full_name', $profile?->full_name ?: $application->user->name) }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <span class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">1. Date of Birth (Age Range) *</span>
                    <div class="flex flex-wrap gap-3">
                        @foreach(\App\Models\ApplicantProfile::AGE_RANGES as $range)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs cursor-pointer">
                                <input type="radio" name="age_range" value="{{ $range }}" @disabled(!$canEdit) @checked(old('age_range', $profile?->age_range) === $range) class="text-[#14532D]">
                                <span>{{ $range }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="md:col-span-2">
                    <span class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">2. Gender (Optional)</span>
                    <div class="flex flex-wrap gap-3">
                        @foreach(\App\Models\ApplicantProfile::GENDERS as $g)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-1.5 text-xs cursor-pointer">
                                <input type="radio" name="gender" value="{{ $g }}" @disabled(!$canEdit) @checked(old('gender', $profile?->gender) === $g) class="text-[#14532D]">
                                <span>{{ $g }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">3. Nationality *</label>
                    <input type="text" name="nationality" @disabled(!$canEdit) value="{{ old('nationality', $profile?->nationality ?: 'Nigerian') }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Passport Photograph (JPG/PNG, max 2MB)</label>
                    <input type="file" name="photo" @disabled(!$canEdit) accept=".jpg,.jpeg,.png" class="w-full text-xs">
                    @if($profile?->photo_path)
                        <p class="text-[11px] text-emerald-700 dark:text-emerald-400 mt-1">Passport photograph uploaded securely.</p>
                    @endif
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">4. Residential Address *</label>
                    <textarea name="address" rows="2" @disabled(!$canEdit) required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('address', $profile?->address) }}</textarea>
                </div>

                <div class="md:col-span-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">5a. Town / City *</label>
                        <input type="text" name="town" @disabled(!$canEdit) value="{{ old('town', $profile?->town) }}" placeholder="e.g. Makurdi" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">5b. LGA *</label>
                        <input type="text" name="lga" @disabled(!$canEdit) value="{{ old('lga', $profile?->lga) }}" placeholder="e.g. Makurdi" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">5c. State *</label>
                        <input type="text" name="state" @disabled(!$canEdit) value="{{ old('state', $profile?->state ?? 'Benue') }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">6a. Phone Number (WhatsApp) *</label>
                    <input type="text" name="phone" @disabled(!$canEdit) value="{{ old('phone', $profile?->phone) }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">6b. Alternative Phone Number</label>
                    <input type="text" name="alt_phone" @disabled(!$canEdit) value="{{ old('alt_phone', $profile?->alt_phone) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">7. Email Address *</label>
                    <input type="email" name="email" @disabled(!$canEdit) value="{{ old('email', $profile?->email ?: $application->user->email) }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
            </div>

            @if($canEdit)
                <div class="flex flex-wrap justify-between gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                    <button type="submit" class="rounded-xl bg-slate-800 dark:bg-slate-700 text-white px-5 py-2.5 text-sm font-semibold">Save Draft</button>
                    <button type="button" @click="goToStep(2)" class="rounded-xl bg-[#14532D] text-white px-5 py-2.5 text-sm font-semibold">Next: Section B (Professional / Business) &rarr;</button>
                </div>
            @endif
        </div>

        {{-- SECTION B: PROFESSIONAL / BUSINESS INFORMATION --}}
        <div x-show="step === 2" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                <h3 class="text-base font-extrabold uppercase tracking-wide text-[#14532D] dark:text-emerald-400">B. Professional / Business Information *</h3>
                <p class="text-xs text-slate-500 mt-0.5">Provide accurate details of your company/business, role, services, and solar qualifications.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">8. Company / Business Name *</label>
                    <input type="text" name="business_name" @disabled(!$canEdit) value="{{ old('business_name', $profile?->business_name) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Contact Person (For Corporate / Business Entities)</label>
                    <input type="text" name="contact_person" @disabled(!$canEdit) value="{{ old('contact_person', $profile?->contact_person) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">9. Business / Office Address *</label>
                    <textarea name="business_address" rows="2" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('business_address', $profile?->business_address) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">10a. Position / Job Title *</label>
                    <input type="text" name="occupation" @disabled(!$canEdit) value="{{ old('occupation', $profile?->occupation) }}" placeholder="e.g. Lead Solar Engineer, Managing Director, Installer" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">10b. Years in the Industry</label>
                    <input type="number" name="experience_years" min="0" max="80" @disabled(!$canEdit) value="{{ old('experience_years', $profile?->experience_years) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <span class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">11. Nature of Business / Work * (Select all that apply)</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach(\App\Models\ApplicantProfile::NATURE_OF_WORK_OPTIONS as $opt)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs cursor-pointer">
                                <input type="checkbox" name="nature_of_work[]" value="{{ $opt }}" @disabled(!$canEdit) @checked(in_array($opt, $natureSelected, true)) class="rounded text-[#14532D]">
                                <span>{{ $opt }}</span>
                            </label>
                        @endforeach
                    </div>
                    <input type="text" name="nature_of_work_other" @disabled(!$canEdit) value="{{ old('nature_of_work_other', $profile?->nature_of_work_other) }}" placeholder="If Other, please specify..." class="mt-2 w-full sm:max-w-md rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">12. Main Products / Services *</label>
                    <textarea name="main_products_services" rows="2" @disabled(!$canEdit) placeholder="e.g. Solar PV installations, hybrid inverters, lithium battery banks, street lighting, solar boreholes..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('main_products_services', $profile?->main_products_services ?: $profile?->specialization_summary) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">13. Areas of Operation *</label>
                    <input type="text" name="areas_of_operation" @disabled(!$canEdit) value="{{ old('areas_of_operation', $profile?->areas_of_operation) }}" placeholder="e.g. Makurdi, Gboko, Otukpo, Benue State & North Central" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">CAC / Business Registration Number (If Applicable)</label>
                    <input type="text" name="cac_registration_number" @disabled(!$canEdit) value="{{ old('cac_registration_number', $profile?->cac_registration_number) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">14. Relevant Qualifications / Certifications *</label>
                    <textarea name="qualifications" rows="3" @disabled(!$canEdit) placeholder="List degrees, diplomas, COREN/NEMSA/NAPTIN or solar technical certifications..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('qualifications', $profile?->qualifications) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Technical Training &amp; Refresher Courses</label>
                    <textarea name="technical_training" rows="2" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('technical_training', $profile?->technical_training) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">Evidence of Solar Practice / Key Projects</label>
                    <textarea name="practice_evidence_notes" rows="2" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('practice_evidence_notes', $profile?->practice_evidence_notes) }}</textarea>
                </div>
            </div>

            @if($canEdit)
                <div class="flex flex-wrap justify-between gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                    <div class="flex gap-2">
                        <button type="button" @click="goToStep(1)" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-sm font-semibold">&larr; Back</button>
                        <button type="submit" class="rounded-xl bg-slate-800 dark:bg-slate-700 text-white px-5 py-2.5 text-sm font-semibold">Save Draft</button>
                    </div>
                    <button type="button" @click="goToStep(3)" class="rounded-xl bg-[#14532D] text-white px-5 py-2.5 text-sm font-semibold">Next: Sections C &amp; D (Interest &amp; Referees) &rarr;</button>
                </div>
            @endif
        </div>

        {{-- SECTIONS C & D: MEMBERSHIP INTEREST, CONTRIBUTION & REFEREES --}}
        <div x-show="step === 3" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-6">
            <div class="space-y-4">
                <div class="border-b border-slate-100 dark:border-slate-800 pb-3">
                    <h3 class="text-base font-extrabold uppercase tracking-wide text-[#14532D] dark:text-emerald-400">C. Membership Interest and Contribution</h3>
                </div>

                <div>
                    <span class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">15. Reason for Seeking Membership * (Select all that apply)</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                        @foreach(\App\Models\ApplicantProfile::MEMBERSHIP_REASON_OPTIONS as $opt)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs cursor-pointer">
                                <input type="checkbox" name="membership_reasons[]" value="{{ $opt }}" @disabled(!$canEdit) @checked(in_array($opt, $reasonsSelected, true)) class="rounded text-[#14532D]">
                                <span>{{ $opt }}</span>
                            </label>
                        @endforeach
                    </div>
                    <input type="text" name="membership_reasons_other" @disabled(!$canEdit) value="{{ old('membership_reasons_other', $profile?->membership_reasons_other) }}" placeholder="If Others, please specify..." class="mt-2 w-full sm:max-w-md rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs">
                </div>

                <div>
                    <span class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1.5">16. Areas in Which You Can Contribute * (Select all that apply)</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
                        @foreach(\App\Models\ApplicantProfile::CONTRIBUTION_AREA_OPTIONS as $opt)
                            <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 dark:border-slate-700 px-3 py-2 text-xs cursor-pointer">
                                <input type="checkbox" name="contribution_areas[]" value="{{ $opt }}" @disabled(!$canEdit) @checked(in_array($opt, $contribSelected, true)) class="rounded text-[#14532D]">
                                <span>{{ $opt }}</span>
                            </label>
                        @endforeach
                    </div>
                    <input type="text" name="contribution_areas_other" @disabled(!$canEdit) value="{{ old('contribution_areas_other', $profile?->contribution_areas_other) }}" placeholder="If Other, please specify..." class="mt-2 w-full sm:max-w-md rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-600 dark:text-slate-400 mb-1">17. Professional / Trade Associations (If Any)</label>
                    <textarea name="trade_associations" rows="2" @disabled(!$canEdit) placeholder="e.g. NSE, REAN, NIEEE, local trade guilds..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('trade_associations', $profile?->trade_associations) }}</textarea>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                <h3 class="text-base font-extrabold uppercase tracking-wide text-[#14532D] dark:text-emerald-400">D. Referees / Introduction (If Applicable) *</h3>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 text-sm">
                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-3 bg-slate-50/70 dark:bg-slate-950/60">
                        <p class="text-xs font-bold uppercase text-[#14532D] dark:text-emerald-400">Referee I / Introduction</p>
                        <div>
                            <label class="block text-xs font-medium mb-1">18. Name of Referee</label>
                            <input type="text" name="referee_1_name" @disabled(!$canEdit) value="{{ old('referee_1_name', $profile?->referee_1_name) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">19. Referee’s Organisation / Position</label>
                            <input type="text" name="referee_1_org_position" @disabled(!$canEdit) value="{{ old('referee_1_org_position', $profile?->referee_1_org_position) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">20. Referee’s Phone Number / WhatsApp</label>
                            <input type="text" name="referee_1_phone" @disabled(!$canEdit) value="{{ old('referee_1_phone', $profile?->referee_1_phone) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-3 bg-slate-50/70 dark:bg-slate-950/60">
                        <p class="text-xs font-bold uppercase text-[#14532D] dark:text-emerald-400">Referee II / Introduction</p>
                        <div>
                            <label class="block text-xs font-medium mb-1">18. Name of Referee</label>
                            <input type="text" name="referee_2_name" @disabled(!$canEdit) value="{{ old('referee_2_name', $profile?->referee_2_name) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">19. Referee’s Organisation / Position</label>
                            <input type="text" name="referee_2_org_position" @disabled(!$canEdit) value="{{ old('referee_2_org_position', $profile?->referee_2_org_position) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium mb-1">20. Referee’s Phone Number / WhatsApp</label>
                            <input type="text" name="referee_2_phone" @disabled(!$canEdit) value="{{ old('referee_2_phone', $profile?->referee_2_phone) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                        </div>
                    </div>
                </div>
            </div>

            @if($canEdit)
                <div class="flex flex-wrap justify-between gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
                    <div class="flex gap-2">
                        <button type="button" @click="goToStep(2)" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-sm font-semibold">&larr; Back</button>
                        <button type="submit" class="rounded-xl bg-slate-800 dark:bg-slate-700 text-white px-5 py-2.5 text-sm font-semibold">Save Draft</button>
                    </div>
                    <button type="button" @click="goToStep(4)" class="rounded-xl bg-[#14532D] text-white px-5 py-2.5 text-sm font-semibold">Next: Upload Docs / Signed Form &rarr;</button>
                </div>
            @endif
        </div>
    </form>

    {{-- Step 4: Upload Completed Signed Form & Private Supporting Documentation --}}
    <div x-show="step === 4" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h3 class="text-base font-extrabold uppercase tracking-wide text-[#14532D] dark:text-emerald-400">Supporting Documentation &amp; Completed Form Upload</h3>
                <p class="text-xs text-slate-500 mt-1">Allowed formats: PDF, JPEG, PNG (max 5 MB). You may also upload a scanned/signed copy of the official ABSID Membership Application Form here. All files are stored privately.</p>
            </div>
            <a href="{{ route('member.application.pdf', $application) }}" class="shrink-0 rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-2 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                Download Printable PDF Form
            </a>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('member.application.documents.upload', $application) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Document Type</label>
                    <select name="document_type" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
                        <option value="completed_application_form">Completed &amp; Signed ABSID Application Form</option>
                        <option value="training_certificate">Technical / Solar Training Certificate</option>
                        <option value="cac_certificate">CAC / Business Registration Document</option>
                        <option value="practice_evidence">Evidence of Solar Practice / Projects</option>
                        <option value="academic_qualification">Academic / Professional Qualification</option>
                        <option value="other">Other Approved Supporting Document</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Select File (PDF, JPG, PNG)</label>
                    <input type="file" name="document" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-sm">
                </div>
                <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-4 py-2 text-sm">
                    Upload Securely
                </button>
            </form>
        @endif

        <div class="divide-y divide-slate-200 dark:divide-slate-800">
            @forelse($application->documents as $doc)
                <div class="py-3 flex items-center justify-between gap-3 text-sm">
                    <div>
                        <p class="font-semibold">{{ $doc->original_filename }}</p>
                        <p class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $doc->document_type)) }} &bull; {{ number_format($doc->size_bytes / 1024, 1) }} KB</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('files.private.application-doc', $doc) }}" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">Download</a>
                        @if($canEdit)
                            <form method="POST" action="{{ route('member.application.documents.delete', [$application, $doc]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline">Remove</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500 py-3">No supporting documents uploaded yet.</p>
            @endforelse
        </div>

        <div class="flex flex-wrap justify-between gap-3 pt-2">
            <button type="button" @click="goToStep(3)" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-sm font-semibold">&larr; Back: Interest &amp; Referees</button>
            <button type="button" @click="goToStep(5)" class="rounded-xl bg-[#14532D] text-white px-5 py-2.5 text-sm font-semibold">Next: Section E (Declaration &amp; Submit) &rarr;</button>
        </div>
    </div>

    {{-- SECTION E: APPLICANT'S DECLARATION & FINAL SUBMISSION --}}
    <div x-show="step === 5" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
        <h3 class="text-base font-extrabold uppercase tracking-wide text-[#14532D] dark:text-emerald-400">E. Applicant’s Declaration *</h3>

        <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 text-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
            <div><span class="text-xs text-slate-500 block">Applicant Name</span><strong>{{ $profile?->full_name ?: 'Not set' }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Category</span><strong>{{ $application->category->name }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Town / LGA / State</span><strong>{{ collect([$profile?->town, $profile?->lga, $profile?->state])->filter()->implode(', ') ?: 'Not set' }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Uploaded Documents</span><strong>{{ $application->documents->count() }} file(s)</strong></div>
        </div>

        <blockquote class="rounded-xl border-l-4 border-[#14532D] bg-emerald-50/50 dark:bg-emerald-950/20 p-4 text-sm italic text-slate-800 dark:text-slate-200 leading-relaxed">
            {{ \App\Models\ApplicantProfile::OFFICIAL_DECLARATION_TEXT }}
        </blockquote>

        @if($canEdit)
            <form method="POST" action="{{ route('member.application.submit', $application) }}" @submit="clearLocalDraft()" class="space-y-3">
                @csrf
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="declaration_accepted" value="1" required class="mt-1 text-[#14532D]">
                    <span>I declare that the information supplied in this application is, to the best of my knowledge, true and accurate.</span>
                </label>
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="good_character_declared" value="1" required class="mt-1 text-[#14532D]">
                    <span>If admitted, I shall not establish, register, promote, finance, operate or participate in any parallel or competing association or union seeking to represent similar vision, mission or objectives within the State, and I affirm I am of good character.</span>
                </label>
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="rules_accepted" value="1" required class="mt-1 text-[#14532D]">
                    <span>I agree to abide by the Constitution, regulations, professional standards and lawful decisions of ABSID, and to fulfil applicable membership obligations, including disciplinary actions, approved dues and levies.</span>
                </label>
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="privacy_acknowledged" value="1" required class="mt-1 text-[#14532D]">
                    <span>I acknowledge the ABSID Privacy Notice governing processing of my membership records.</span>
                </label>

                <div class="max-w-md pt-2">
                    <label class="block text-sm font-medium mb-1">Applicant’s Name &amp; Electronic Signature *</label>
                    <input type="text" name="declaration_signed_name" value="{{ old('declaration_signed_name', $profile?->full_name ?: $application->user->name) }}" required
                           class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2.5 text-sm">
                </div>

                <div class="pt-4">
                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-bold px-6 py-3 text-sm transition">
                        Submit Official Membership Application
                    </button>
                </div>
            </form>
        @else
            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 p-4 text-sm">
                Submitted by <strong>{{ $application->declaration_signed_name }}</strong> on {{ $application->declaration_signed_at?->timezone('Africa/Lagos')->format('d M Y, g:i A') }} WAT.
            </div>
        @endif
    </div>
</div>
@endsection
