@extends('layouts.dashboard')
@section('title', 'Review Application '.$application->reference)
@section('page_title', 'Application Review: '.$application->reference)

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Left 2 Columns: Profile, Documents, Endorsements, History --}}
    <div class="lg:col-span-2 space-y-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-800">
                <div>
                    <span class="text-xs font-bold uppercase text-[#16A34A]">{{ $application->category->name }} &bull; {{ ucfirst($application->applicant_type) }}</span>
                    <h2 class="text-xl font-extrabold mt-0.5">{{ $application->displayName() }}</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.applications.pdf', $application) }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                        Download Form PDF
                    </a>
                    <span class="rounded-full bg-emerald-50 dark:bg-emerald-950 text-[#14532D] dark:text-emerald-300 px-3.5 py-1 text-xs font-bold">
                        {{ $application->status->label() }} (Rev {{ $application->current_revision }})
                    </span>
                </div>
            </div>

            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div><dt class="text-xs text-slate-500">Email</dt><dd class="font-medium">{{ $application->profile?->email ?: $application->user->email }}</dd></div>
                <div><dt class="text-xs text-slate-500">Phone (WhatsApp / Alt)</dt><dd class="font-medium">{{ $application->profile?->phone ?: $application->user->phone }}{{ $application->profile?->alt_phone ? ' / '.$application->profile->alt_phone : '' }}</dd></div>
                @if($application->profile?->age_range || $application->profile?->gender || $application->profile?->nationality)
                    <div><dt class="text-xs text-slate-500">Age Range / Gender</dt><dd class="font-medium">{{ $application->profile?->age_range ?: '—' }} {{ $application->profile?->gender ? '• '.$application->profile->gender : '' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Nationality</dt><dd class="font-medium">{{ $application->profile?->nationality ?: '—' }}</dd></div>
                @endif
                <div><dt class="text-xs text-slate-500">Town / LGA / State</dt><dd class="font-medium">{{ collect([$application->profile?->town, $application->profile?->lga, $application->profile?->state])->filter()->implode(' / ') ?: '—' }}</dd></div>
                <div><dt class="text-xs text-slate-500">Company / Position</dt><dd class="font-medium">{{ $application->profile?->business_name ?: '—' }}{{ $application->profile?->occupation ? ' — '.$application->profile->occupation : '' }}{{ $application->profile?->experience_years !== null ? ' ('.$application->profile->experience_years.' yrs)' : '' }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Residential Address</dt><dd>{{ $application->profile?->address ?: '—' }}</dd></div>
                @if($application->profile?->business_address)
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Business / Office Address</dt><dd>{{ $application->profile->business_address }}</dd></div>
                @endif
                @if(!empty($application->profile?->nature_of_work))
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Nature of Business / Work</dt><dd>{{ implode(', ', $application->profile->nature_of_work) }}{{ $application->profile->nature_of_work_other ? ' ('.$application->profile->nature_of_work_other.')' : '' }}</dd></div>
                @endif
                @if($application->profile?->main_products_services || $application->profile?->areas_of_operation)
                    <div><dt class="text-xs text-slate-500">Main Products / Services</dt><dd>{{ $application->profile?->main_products_services ?: '—' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Areas of Operation</dt><dd>{{ $application->profile?->areas_of_operation ?: '—' }}</dd></div>
                @endif
                <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Qualifications &amp; Experience</dt><dd class="whitespace-pre-line">{{ $application->profile?->qualifications ?: '—' }} {{ $application->profile?->experience_summary ? "\n".$application->profile->experience_summary : '' }}</dd></div>
                @if(!empty($application->profile?->membership_reasons))
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Reasons for Seeking Membership</dt><dd>{{ implode(', ', $application->profile->membership_reasons) }}{{ $application->profile->membership_reasons_other ? ' ('.$application->profile->membership_reasons_other.')' : '' }}</dd></div>
                @endif
                @if(!empty($application->profile?->contribution_areas))
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Areas of Contribution</dt><dd>{{ implode(', ', $application->profile->contribution_areas) }}{{ $application->profile->contribution_areas_other ? ' ('.$application->profile->contribution_areas_other.')' : '' }}</dd></div>
                @endif
                @if($application->profile?->trade_associations)
                    <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Professional / Trade Associations</dt><dd>{{ $application->profile->trade_associations }}</dd></div>
                @endif
                @if($application->profile?->referee_1_name || $application->profile?->referee_2_name)
                    <div><dt class="text-xs text-slate-500">Referee I</dt><dd>{{ $application->profile?->referee_1_name ?: '—' }}<br><span class="text-xs text-slate-500">{{ $application->profile?->referee_1_org_position }} {{ $application->profile?->referee_1_phone ? '• '.$application->profile->referee_1_phone : '' }}</span></dd></div>
                    <div><dt class="text-xs text-slate-500">Referee II</dt><dd>{{ $application->profile?->referee_2_name ?: '—' }}<br><span class="text-xs text-slate-500">{{ $application->profile?->referee_2_org_position }} {{ $application->profile?->referee_2_phone ? '• '.$application->profile->referee_2_phone : '' }}</span></dd></div>
                @endif
            </dl>

            @if($application->honoraryNomination)
                <div class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-800 rounded-xl bg-amber-50 dark:bg-amber-950/30 p-4 text-xs">
                    <p class="font-bold text-amber-900 dark:text-amber-300">Honorary Nomination Citation (by {{ $application->honoraryNomination->nominator?->name }})</p>
                    <p class="mt-1 text-slate-700 dark:text-slate-300">{{ $application->honoraryNomination->citation }}</p>
                    <p class="mt-1 text-slate-600 dark:text-slate-400"><strong>Justification:</strong> {{ $application->honoraryNomination->service_justification }}</p>
                </div>
            @endif
        </div>

        {{-- Invoices & Payment Status --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="font-bold text-base mb-3">Application &amp; Registration Fee Ledger</h3>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @forelse($application->invoices as $inv)
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-bold">{{ $inv->invoice_type->label() }} <span class="font-mono text-slate-500">({{ $inv->invoice_number }})</span></p>
                            <p class="text-slate-500">Status: <strong class="uppercase">{{ $inv->status->label() }}</strong></p>
                        </div>
                        <span class="font-extrabold text-[#14532D] dark:text-emerald-400">{{ $inv->formattedAmount() }}</span>
                    </div>
                @empty
                    <p class="text-slate-500">No invoices generated.</p>
                @endforelse
            </div>
        </div>

        {{-- Private Supporting Documents --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="font-bold text-base mb-3">Private Supporting Documents ({{ $application->documents->count() }})</h3>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                @forelse($application->documents as $doc)
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="font-semibold">{{ $doc->original_filename }}</p>
                            <p class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $doc->document_type)) }}</p>
                        </div>
                        <a href="{{ route('files.private.application-doc', $doc) }}" class="text-xs font-semibold text-[#14532D] dark:text-emerald-400 hover:underline">Secure Download</a>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No documents uploaded.</p>
                @endforelse
            </div>
        </div>

        {{-- Executive Endorsements --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-bold text-base">Executive Council Endorsements</h3>
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $validEndorsementCount >= 2 ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                    {{ $validEndorsementCount }} / 2 Valid (Rev {{ $application->current_revision }})
                </span>
            </div>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                @forelse($application->endorsements as $end)
                    <div class="py-3 flex items-start justify-between gap-3 {{ !$end->is_valid ? 'opacity-60' : '' }}">
                        <div>
                            <p class="font-bold">{{ $end->executive->name }} <span class="text-xs font-normal text-slate-500">({{ $end->executive_role_snapshot }})</span></p>
                            <p class="text-xs text-slate-500">Rev {{ $end->application_revision }} &bull; {{ ucfirst($end->decision) }} via {{ str_replace('_', ' ', $end->endorsement_method) }} &bull; {{ $end->endorsed_at->format('d M Y, H:i') }}</p>
                            @if($end->comments)<p class="text-xs mt-1">{{ $end->comments }}</p>@endif
                            @if(!$end->is_valid)<p class="text-xs text-rose-600 mt-1">Invalidated: {{ $end->invalidation_reason }}</p>@endif
                        </div>
                        @if($end->signed_document_path)
                            <a href="{{ route('files.private.endorsement-doc', $end) }}" class="text-xs font-semibold text-[#14532D] hover:underline shrink-0">Signed Doc</a>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">No endorsements recorded yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Status History --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h3 class="font-bold text-base mb-3">Workflow Audit History</h3>
            <ol class="space-y-2 text-xs">
                @foreach($application->statusHistories as $hist)
                    <li class="flex items-start justify-between gap-3 py-1.5 border-b border-slate-100 dark:border-slate-800 last:border-0">
                        <div>
                            <strong>{{ $hist->to_status }}</strong>
                            @if($hist->reason)<span class="text-slate-600 dark:text-slate-400"> — {{ $hist->reason }}</span>@endif
                        </div>
                        <span class="text-slate-400 shrink-0">{{ $hist->created_at->format('d M Y H:i') }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>

    {{-- Right Column: Governance Action Panels --}}
    <div class="space-y-5">
        {{-- 1. Issue Official Form --}}
        @can('applications.issue_form')
            @if(in_array($application->status, [\App\Enums\ApplicationStatus::ApplicationFeePaid, \App\Enums\ApplicationStatus::AwaitingOfficialForm]))
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-emerald-300 dark:border-emerald-800 p-5">
                    <h3 class="font-bold text-sm mb-2">Issue Official Application Form</h3>
                    <p class="text-xs text-slate-500 mb-3">Application fee is verified. Authorize the official form so the applicant can complete and submit.</p>
                    <form method="POST" action="{{ route('admin.applications.issue-form', $application) }}">
                        @csrf
                        <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm">
                            Issue Official Application Form
                        </button>
                    </form>
                </div>
            @endif
        @endcan

        {{-- 2. Preliminary Screening --}}
        @can('applications.screen')
            @if(in_array($application->status, [\App\Enums\ApplicationStatus::Submitted, \App\Enums\ApplicationStatus::UnderPreliminaryReview]))
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 space-y-3">
                    <h3 class="font-bold text-sm">Preliminary Screening</h3>
                    <form method="POST" action="{{ route('admin.applications.screen', $application) }}" class="space-y-3">
                        @csrf
                        <select name="outcome" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                            <option value="cleared">Clear for Executive Endorsements</option>
                            <option value="correction_required">Return for Corrections</option>
                        </select>
                        <textarea name="applicant_feedback" rows="2" placeholder="Applicant-facing guidance (required if requesting corrections)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs"></textarea>
                        <textarea name="internal_notes" rows="2" placeholder="Confidential internal notes (never sent to applicant)" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs"></textarea>
                        <button type="submit" class="w-full rounded-xl bg-[#14532D] text-white font-semibold py-2 text-xs">Record Screening</button>
                    </form>
                </div>
            @endif
        @endcan

        {{-- 3. Individual Executive Endorsement --}}
        @if($canEndorseNow && in_array($application->status, [\App\Enums\ApplicationStatus::AwaitingExecutiveEndorsements, \App\Enums\ApplicationStatus::PartiallyEndorsed]))
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-indigo-300 dark:border-indigo-800 p-5 space-y-3">
                <h3 class="font-bold text-sm">Record Executive Endorsement</h3>
                <p class="text-xs text-slate-500">Two distinct eligible Executive Council members must endorse before Council review.</p>
                <form method="POST" action="{{ route('admin.applications.endorse', $application) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    <select name="decision" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                        <option value="endorsed">Endorse Application</option>
                        <option value="declined">Decline Endorsement</option>
                    </select>
                    <select name="endorsement_method" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                        <option value="electronic">Electronic Endorsement Acknowledgement</option>
                        <option value="uploaded_document">Upload Signed Endorsement Document</option>
                    </select>
                    <input type="file" name="signed_document" accept="image/*,application/pdf" class="w-full text-xs">
                    <textarea name="comments" rows="2" placeholder="Endorsement comments..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs"></textarea>
                    <button type="submit" class="w-full rounded-xl bg-indigo-700 hover:bg-indigo-800 text-white font-semibold py-2 text-xs">Submit My Endorsement</button>
                </form>
            </div>
        @endif

        {{-- 4. Executive Council Formal Decision (Strictly after 2 valid endorsements) --}}
        @can('applications.record_council_decision')
            @if(in_array($application->status, [\App\Enums\ApplicationStatus::FullyEndorsed, \App\Enums\ApplicationStatus::AwaitingExecutiveCouncilDecision]) && $validEndorsementCount >= 2)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-emerald-400 dark:border-emerald-700 p-5 space-y-3">
                    <h3 class="font-bold text-sm">Record Executive Council Decision</h3>
                    <form method="POST" action="{{ route('admin.applications.council-decision', $application) }}" class="space-y-3">
                        @csrf
                        <select name="decision" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                            <option value="approved">Approve Application</option>
                            <option value="deferred">Return for Revision (Invalidates Endorsements)</option>
                            <option value="rejected">Reject Application</option>
                        </select>
                        <input type="text" name="meeting_reference" required placeholder="Council Meeting / Minutes Ref" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                        <input type="date" name="meeting_date" required value="{{ now()->toDateString() }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                        <textarea name="summary" rows="2" placeholder="Resolution summary..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs"></textarea>
                        <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-bold py-2.5 text-xs">Record Council Decision</button>
                    </form>
                </div>
            @endif
        @endcan

        {{-- 5. General Body Conferral (Honorary Only) --}}
        @can('applications.record_honorary_conferral')
            @if($application->status === \App\Enums\ApplicationStatus::AwaitingGeneralBodyConferral)
                <div class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-400 p-5 space-y-3">
                    <h3 class="font-bold text-sm">Record General Body Conferral (Honorary)</h3>
                    <form method="POST" action="{{ route('admin.applications.honorary-conferral', $application) }}" class="space-y-3">
                        @csrf
                        <select name="decision" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                            <option value="conferred">Conferred by General Body</option>
                            <option value="declined">Declined by General Body</option>
                        </select>
                        <input type="text" name="general_body_meeting_reference" required placeholder="General Body Resolution Reference" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                        <input type="date" name="conferral_date" required value="{{ now()->toDateString() }}" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs">
                        <textarea name="resolution_summary" rows="2" placeholder="Resolution details..." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-xs"></textarea>
                        <button type="submit" class="w-full rounded-xl bg-amber-600 text-white font-bold py-2 text-xs">Record Conferral</button>
                    </form>
                </div>
            @endif
        @endcan
    </div>
</div>
@endsection
