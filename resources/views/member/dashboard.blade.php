@extends('layouts.dashboard')
@section('title', 'Member Portal Dashboard — ABSID')
@section('page_title', 'My Portal Overview')

@section('content')
<div class="space-y-6">
    {{-- Active Member Banner --}}
    @if($member)
        <div class="rounded-2xl bg-[#14532D] text-white p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-sm">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/15 px-3 py-1 text-xs font-semibold text-[#FACC15]">
                    Active Registered Member &bull; {{ $member->category->name }}
                </span>
                <h2 class="text-2xl font-extrabold mt-2">{{ $member->display_name }}</h2>
                <p class="text-sm text-emerald-100 mt-1 font-mono">Registration No.: {{ $member->registration_number }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('member.documents.index') }}" class="rounded-xl bg-[#FACC15] text-[#0F172A] px-4 py-2 text-sm font-bold hover:bg-yellow-300 transition">
                    Certificate &amp; ID Card
                </a>
                <a href="{{ route('member.directory.edit') }}" class="rounded-xl bg-white/10 hover:bg-white/20 px-4 py-2 text-sm font-semibold text-white transition">
                    Directory Settings
                </a>
            </div>
        </div>
    @elseif($application)
        {{-- Application Status & Next Action Guidance --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Application {{ $application->reference }} &bull; {{ $application->category->name }}</span>
                    <h2 class="text-xl font-extrabold mt-1">{{ $application->status->label() }}</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1.5">{{ $application->status->nextActionForApplicant() }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if($application->status->isEditableByApplicant() && $application->form_issued_at)
                        @php
                            $resumeStep = (int) ($application->profile?->last_step ?? 1);
                            $resumeStepLabel = \App\Models\ApplicantProfile::FORM_STEP_LABELS[$resumeStep] ?? 'A. Personal Info';
                            $hasSavedProgress = $application->profile?->last_saved_at !== null || $resumeStep > 1;
                        @endphp
                        <a href="{{ route('member.application.show', $application) }}" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white px-4 py-2.5 text-sm font-semibold transition">
                            {{ $hasSavedProgress ? 'Resume Application Form ('.$resumeStepLabel.')' : 'Open Official Application Form' }}
                        </a>
                    @elseif($application->form_issued_at)
                        <a href="{{ route('member.application.show', $application) }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-sm font-semibold">
                            View Submitted Form
                        </a>
                    @else
                        <a href="{{ route('membership.form.download') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                            Download Blank Form (PDF)
                        </a>
                    @endif
                    @if($unpaidInvoices->isNotEmpty())
                        <a href="{{ route('member.invoices.index') }}" class="rounded-xl bg-amber-500 hover:bg-amber-600 text-white px-4 py-2.5 text-sm font-semibold transition">
                            Pay Outstanding Invoice
                        </a>
                    @endif
                    @if($application->status->canTransitionTo(\App\Enums\ApplicationStatus::Withdrawn))
                        <form method="POST" action="{{ route('member.application.withdraw', $application) }}" onsubmit="return confirm('Withdraw this application? Note that any paid application fee is non-refundable.');">
                            @csrf
                            <button type="submit" class="rounded-xl border border-rose-300 text-rose-600 hover:bg-rose-50 px-3.5 py-2.5 text-xs font-semibold transition">
                                Withdraw
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            {{-- Progress Steps --}}
            <div class="mt-6 grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                @php
                    $statusVal = $application->status->value;
                    $stageOrder = [
                        'fee' => !in_array($statusVal, ['awaiting_application_fee']),
                        'form' => (bool) $application->submitted_at,
                        'endorse' => $validEndorsementCount >= 2 || in_array($statusVal, ['fully_endorsed', 'awaiting_executive_council_decision', 'awaiting_general_body_conferral', 'approved', 'awaiting_registration_fee', 'registration_fee_paid', 'registration_completed']),
                        'approval' => in_array($statusVal, ['approved', 'awaiting_registration_fee', 'registration_fee_paid', 'registration_completed']),
                        'complete' => $statusVal === 'registration_completed',
                    ];
                @endphp
                <div class="rounded-xl border p-3 {{ $stageOrder['fee'] ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}">
                    <p class="font-bold">1. App Fee</p>
                    <p class="text-slate-500 mt-0.5">{{ $stageOrder['fee'] ? 'Verified' : 'Pending' }}</p>
                </div>
                <div class="rounded-xl border p-3 {{ $stageOrder['form'] ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}">
                    <p class="font-bold">2. Official Form</p>
                    <p class="text-slate-500 mt-0.5">{{ $application->submitted_at ? 'Submitted (Rev '.$application->current_revision.')' : ($application->form_issued_at ? 'Issued (Draft)' : 'Awaiting Issuance') }}</p>
                </div>
                <div class="rounded-xl border p-3 {{ $stageOrder['endorse'] ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}">
                    <p class="font-bold">3. Endorsements</p>
                    <p class="text-slate-500 mt-0.5">{{ min($validEndorsementCount, 2) }} of 2 Executives</p>
                </div>
                <div class="rounded-xl border p-3 {{ $stageOrder['approval'] ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}">
                    <p class="font-bold">4. Council Approval</p>
                    <p class="text-slate-500 mt-0.5">{{ $stageOrder['approval'] ? 'Approved' : 'Pending' }}</p>
                </div>
                <div class="rounded-xl border p-3 {{ $stageOrder['complete'] ? 'border-emerald-300 bg-emerald-50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}">
                    <p class="font-bold">5. Registration</p>
                    <p class="text-slate-500 mt-0.5">{{ $stageOrder['complete'] ? 'Active Member' : 'Awaiting Fee/Completion' }}</p>
                </div>
            </div>

            @if($application->status === \App\Enums\ApplicationStatus::CorrectionRequired && $application->reviews->isNotEmpty())
                @php $latestFeedback = $application->reviews->firstWhere('applicant_feedback', '!=', null); @endphp
                @if($latestFeedback)
                    <div class="mt-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 text-sm">
                        <p class="font-bold text-amber-900 dark:text-amber-300">Requested Corrections:</p>
                        <p class="text-amber-800 dark:text-amber-200 mt-1">{{ $latestFeedback->applicant_feedback }}</p>
                    </div>
                @endif
            @endif
        </div>
    @else
        {{-- Start New Application (Step 2: Category Selection) --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <span class="inline-flex rounded-full bg-emerald-50 text-[#14532D] px-3 py-1 text-xs font-bold">Step 2 &bull; Choose Membership Category</span>
            <h2 class="text-xl font-extrabold mt-2">Start Your ABSID Membership Application</h2>
            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1 mb-6">
                Select your eligible category below to generate your non-refundable application fee invoice. (Honorary Membership is by General Body nomination and conferral only.)
            </p>

            <form method="POST" action="{{ route('member.application.start') }}" class="space-y-5">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($selfCategories as $cat)
                        @php $fee = $cat->activeFeeSchedule; @endphp
                        <label class="cursor-pointer rounded-2xl border border-slate-200 dark:border-slate-700 p-5 hover:border-[#16A34A] flex gap-3 items-start">
                            <input type="radio" name="membership_category_id" value="{{ $cat->id }}" required class="mt-1 text-[#14532D]">
                            <div>
                                <p class="font-bold text-base">{{ $cat->name }}</p>
                                <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">{{ $cat->description }}</p>
                                @if($fee)
                                    <p class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 mt-2">
                                        Application Fee: {{ \App\Models\MembershipFeeSchedule::formatNgn($fee->application_fee_kobo) }} (Non-refundable) &bull;
                                        Post-Approval Registration: {{ \App\Models\MembershipFeeSchedule::formatNgn($fee->registration_fee_kobo) }}
                                    </p>
                                @endif
                            </div>
                        </label>
                    @endforeach
                </div>

                <div class="max-w-xs">
                    <label for="applicant_type" class="block text-sm font-medium mb-1">Applicant Type</label>
                    <select id="applicant_type" name="applicant_type" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2.5 text-sm">
                        <option value="individual">Individual Practitioner</option>
                        <option value="business">Registered Business / Organization</option>
                    </select>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-6 py-2.5 text-sm transition">
                        Generate Application Fee Invoice
                    </button>
                    <a href="{{ route('membership.form.download') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-4 py-2.5 text-sm font-semibold hover:bg-slate-50 dark:hover:bg-slate-800 transition">
                        Preview Blank Form (PDF)
                    </a>
                </div>
            </form>
        </div>
    @endif

    {{-- Bottom Grid: Invoices & Announcements --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-base">Outstanding Invoices</h3>
                <a href="{{ route('member.invoices.index') }}" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">All invoices</a>
            </div>
            @forelse($unpaidInvoices as $inv)
                <div class="py-3 border-b border-slate-100 dark:border-slate-800 last:border-0 flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold">{{ $inv->description }}</p>
                        <p class="text-xs text-slate-500 font-mono">{{ $inv->invoice_number }} &bull; {{ $inv->status->label() }}</p>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="font-bold text-sm">{{ $inv->formattedAmount() }}</p>
                        <a href="{{ route('member.invoices.index') }}" class="text-xs font-semibold text-[#16A34A] hover:underline">Pay now</a>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">You have no unpaid invoices at this time.</p>
            @endforelse
        </div>

        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="font-bold text-base mb-4">Association Announcements</h3>
            @forelse($announcements as $ann)
                <div class="py-3 border-b border-slate-100 dark:border-slate-800 last:border-0">
                    <p class="text-sm font-semibold">{{ $ann->title }}</p>
                    <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">{{ $ann->body }} @if($ann->attachment)<a class="underline" href="{{ route('notice.file',$ann->id) }}">Download notice PDF</a>@endif</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">No announcements published yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
