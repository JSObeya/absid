@extends('layouts.dashboard')
@section('title', 'Official Application Form — ABSID')
@section('page_title', 'Official Application Form: '.$application->reference)

@section('content')
<div x-data="{ step: 1 }" class="space-y-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase text-[#16A34A]">{{ $application->category->name }} &bull; Revision {{ $application->current_revision }}</p>
            <p class="text-sm text-slate-600 dark:text-slate-400">Status: <strong>{{ $application->status->label() }}</strong></p>
        </div>
        <div class="flex flex-wrap gap-2 text-xs font-semibold">
            @foreach([1 => '1. Personal / Business', 2 => '2. Professional Info', 3 => '3. Supporting Docs', 4 => '4. Declaration & Submit'] as $num => $label)
                <button type="button" @click="step = {{ $num }}"
                        :class="step === {{ $num }} ? 'bg-[#14532D] text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300'"
                        class="rounded-xl px-3.5 py-2 transition">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Steps 1 & 2: Draft Save Form --}}
    <form method="POST" action="{{ route('member.application.draft', $application) }}" enctype="multipart/form-data" class="space-y-6">
        @csrf
        <div x-show="step === 1" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <h2 class="text-lg font-bold">Step 4: Personal or Business Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Applicant Type</label>
                    <select name="applicant_type" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                        <option value="individual" @selected($application->applicant_type === 'individual')>Individual</option>
                        <option value="business" @selected($application->applicant_type === 'business')>Business / Entity</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Full Name</label>
                    <input type="text" name="full_name" @disabled(!$canEdit) value="{{ old('full_name', $profile?->full_name) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Registered Business / Organization Name (if applicable)</label>
                    <input type="text" name="business_name" @disabled(!$canEdit) value="{{ old('business_name', $profile?->business_name) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Contact Person (for Business Entities)</label>
                    <input type="text" name="contact_person" @disabled(!$canEdit) value="{{ old('contact_person', $profile?->contact_person) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Telephone Number *</label>
                    <input type="text" name="phone" @disabled(!$canEdit) value="{{ old('phone', $profile?->phone) }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Email Address *</label>
                    <input type="email" name="email" @disabled(!$canEdit) value="{{ old('email', $profile?->email) }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">State of Operation *</label>
                    <input type="text" name="state" @disabled(!$canEdit) value="{{ old('state', $profile?->state ?? 'Benue') }}" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Local Government Area (LGA)</label>
                    <input type="text" name="lga" @disabled(!$canEdit) value="{{ old('lga', $profile?->lga) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium mb-1">Business / Correspondence Address *</label>
                    <textarea name="address" rows="2" @disabled(!$canEdit) required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('address', $profile?->address) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Occupation / Primary Role</label>
                    <input type="text" name="occupation" @disabled(!$canEdit) value="{{ old('occupation', $profile?->occupation) }}" placeholder="e.g. Solar Installer, Solar Dealer, Engineer" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Passport Photograph or Business Logo (JPG/PNG, max 2MB)</label>
                    <input type="file" name="photo" @disabled(!$canEdit) accept=".jpg,.jpeg,.png" class="w-full text-sm">
                </div>
            </div>
            @if($canEdit)
                <div class="flex justify-between pt-4 border-t border-slate-200 dark:border-slate-800">
                    <button type="submit" class="rounded-xl bg-slate-800 dark:bg-slate-700 text-white px-5 py-2.5 text-sm font-semibold">Save Draft</button>
                    <button type="button" @click="step = 2" class="rounded-xl bg-[#14532D] text-white px-5 py-2.5 text-sm font-semibold">Next: Professional Info &rarr;</button>
                </div>
            @endif
        </div>

        <div x-show="step === 2" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <h2 class="text-lg font-bold">Step 5: Professional &amp; Sector Information</h2>
            <p class="text-xs text-slate-500">Provide accurate details of your qualifications, solar industry engagement, training, and practice experience.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Areas of Specialization</label>
                    <input type="text" name="specialization_summary" @disabled(!$canEdit) value="{{ old('specialization_summary', $profile?->specialization_summary) }}" placeholder="e.g. Residential PV, Hybrid Inverters, Lithium Storage" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Years of Practical Experience</label>
                    <input type="number" name="experience_years" min="0" max="80" @disabled(!$canEdit) value="{{ old('experience_years', $profile?->experience_years) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Relevant Qualifications</label>
                    <textarea name="qualifications" rows="3" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('qualifications', $profile?->qualifications) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Solar Industry Involvement</label>
                    <textarea name="industry_involvement" rows="3" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('industry_involvement', $profile?->industry_involvement) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Technical Training &amp; Refresher Courses</label>
                    <textarea name="technical_training" rows="3" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('technical_training', $profile?->technical_training) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Professional Certifications</label>
                    <textarea name="certifications" rows="3" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('certifications', $profile?->certifications) }}</textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">CAC / Business Registration Number (if applicable)</label>
                    <input type="text" name="cac_registration_number" @disabled(!$canEdit) value="{{ old('cac_registration_number', $profile?->cac_registration_number) }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Evidence of Professional Practice Summary</label>
                    <textarea name="practice_evidence_notes" rows="2" @disabled(!$canEdit) class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('practice_evidence_notes', $profile?->practice_evidence_notes) }}</textarea>
                </div>
            </div>
            @if($canEdit)
                <div class="flex justify-between pt-4 border-t border-slate-200 dark:border-slate-800">
                    <button type="submit" class="rounded-xl bg-slate-800 dark:bg-slate-700 text-white px-5 py-2.5 text-sm font-semibold">Save Draft</button>
                    <button type="button" @click="step = 3" class="rounded-xl bg-[#14532D] text-white px-5 py-2.5 text-sm font-semibold">Next: Supporting Documents &rarr;</button>
                </div>
            @endif
        </div>
    </form>

    {{-- Step 3: Private Supporting Documentation --}}
    <div x-show="step === 3" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
        <div>
            <h2 class="text-lg font-bold">Step 6: Supporting Documentation (Private Encrypted Storage)</h2>
            <p class="text-xs text-slate-500 mt-1">Allowed formats: PDF, JPEG, PNG (max 5 MB). Documents are stored strictly outside the public web root and accessible only to authorized reviewers.</p>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('member.application.documents.upload', $application) }}" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end bg-slate-50 dark:bg-slate-950 p-4 rounded-xl border border-slate-200 dark:border-slate-800">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Document Type</label>
                    <select name="document_type" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm">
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

        <div class="flex justify-end pt-2">
            <button type="button" @click="step = 4" class="rounded-xl bg-[#14532D] text-white px-5 py-2.5 text-sm font-semibold">Next: Declaration &amp; Submission &rarr;</button>
        </div>
    </div>

    {{-- Step 4: Declaration & Final Submission --}}
    <div x-show="step === 4" x-cloak class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-5">
        <h2 class="text-lg font-bold">Step 7: Declaration &amp; Official Submission</h2>

        <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 p-4 text-sm grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><span class="text-xs text-slate-500 block">Applicant Name</span><strong>{{ $profile?->full_name ?: 'Not set' }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Category</span><strong>{{ $application->category->name }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Location</span><strong>{{ $profile?->state }}{{ $profile?->lga ? ', '.$profile->lga : '' }}</strong></div>
            <div><span class="text-xs text-slate-500 block">Uploaded Documents</span><strong>{{ $application->documents->count() }} file(s)</strong></div>
        </div>

        @if($canEdit)
            <form method="POST" action="{{ route('member.application.submit', $application) }}" class="space-y-3">
                @csrf
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="declaration_accepted" value="1" required class="mt-1 text-[#14532D]">
                    <span>I declare that all information and supporting documents provided in this application are true, complete, and accurate.</span>
                </label>
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="good_character_declared" value="1" required class="mt-1 text-[#14532D]">
                    <span>I affirm that I am of good character and committed to ethical, safe solar practice.</span>
                </label>
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="rules_accepted" value="1" required class="mt-1 text-[#14532D]">
                    <span>I agree to abide by the ABSID Constitution, ethical standards, and admission/disciplinary provisions.</span>
                </label>
                <label class="flex items-start gap-2.5 text-sm">
                    <input type="checkbox" name="privacy_acknowledged" value="1" required class="mt-1 text-[#14532D]">
                    <span>I acknowledge the ABSID Privacy Notice governing processing of my membership records.</span>
                </label>

                <div class="max-w-md pt-2">
                    <label class="block text-sm font-medium mb-1">Electronic Signature (Type Your Full Name)</label>
                    <input type="text" name="declaration_signed_name" value="{{ old('declaration_signed_name', $profile?->full_name) }}" required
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
