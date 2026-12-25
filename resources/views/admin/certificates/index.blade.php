@extends('layouts.dashboard')
@section('title', 'Certificates, Templates & Signatories — ABSID Admin')
@section('page_title', 'Certificates, ID Cards & Authorized Signatories')

@section('content')
<div class="space-y-6">
    {{-- Independent Document Readiness Indicators --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div class="rounded-2xl border p-4 {{ $readiness['certificate_ready'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-200' : 'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-200' }}">
            <p class="font-bold uppercase tracking-wider text-[11px]">Membership Certificate</p>
            <p class="text-sm font-extrabold mt-1">{{ $readiness['certificate_ready'] ? 'Ready for Issuance' : 'Locked / Pending' }}</p>
            <p class="mt-0.5 opacity-80">Template: {{ $readiness['certificate_template_approved'] ? 'Approved' : 'Unapproved' }}</p>
        </div>
        <div class="rounded-2xl border p-4 {{ $readiness['id_card_individual_ready'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-200' : 'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-200' }}">
            <p class="font-bold uppercase tracking-wider text-[11px]">Individual ID Card</p>
            <p class="text-sm font-extrabold mt-1">{{ $readiness['id_card_individual_ready'] ? 'Ready for Issuance' : 'Locked / Pending' }}</p>
            <p class="mt-0.5 opacity-80">Template: {{ $readiness['id_card_individual_template_approved'] ? 'Approved' : 'Unapproved' }}</p>
        </div>
        <div class="rounded-2xl border p-4 {{ $readiness['id_card_business_ready'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-200' : 'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-200' }}">
            <p class="font-bold uppercase tracking-wider text-[11px]">Business Entity ID Card</p>
            <p class="text-sm font-extrabold mt-1">{{ $readiness['id_card_business_ready'] ? 'Ready' : 'Locked / Pending' }}</p>
            <p class="mt-0.5 opacity-80">
                @if($readiness['id_card_business_template_approved']) Dedicated Business Template
                @elseif($readiness['id_card_business_uses_fallback']) Using Approved Standard Fallback
                @else Unapproved
                @endif
            </p>
        </div>
        <div class="rounded-2xl border p-4 {{ $readiness['signatory_ready'] ? 'bg-emerald-50 border-emerald-200 text-emerald-900 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-200' : 'bg-amber-50 border-amber-200 text-amber-900 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-200' }}">
            <p class="font-bold uppercase tracking-wider text-[11px]">Authorized Signatories</p>
            <p class="text-sm font-extrabold mt-1">{{ $readiness['approved_signatories_count'] }} Active Eligible</p>
            <p class="mt-0.5 opacity-80">Signature Asset Policy: {{ $readiness['require_signatory_asset'] ? 'Required' : 'Optional' }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Document Templates --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <h2 class="font-bold text-base">Document Templates &amp; Official Letterhead</h2>
                <a href="{{ route('admin.certificates.letterhead') }}" target="_blank" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                    Preview A4 Letterhead PDF
                </a>
            </div>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                @foreach($templates as $tpl)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $tpl->name }}</p>
                            <p class="text-xs text-slate-500">{{ strtoupper($tpl->type) }} v{{ $tpl->version }} &bull; {{ $tpl->is_approved ? 'Approved' : 'Draft (Pending Approval)' }}</p>
                        </div>
                        @if(!$tpl->is_approved && auth()->user()->can('certificates.approve_templates'))
                            <form method="POST" action="{{ route('admin.certificates.templates.approve', $tpl) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 text-xs font-semibold">Approve</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Authorized Signatories --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <h2 class="font-bold text-base">Authorized Signatories (Private Asset Storage)</h2>
            @can('certificates.approve_templates')
                <form method="POST" action="{{ route('admin.certificates.signatories.store') }}" enctype="multipart/form-data" class="space-y-2.5 text-xs border-b border-slate-200 dark:border-slate-800 pb-4">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="name" required placeholder="Signatory Full Name" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                        <input type="text" name="title" required placeholder="Official Title" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <label class="block"><span class="text-[11px] text-slate-500">Signature (PNG/JPG)</span><input type="file" name="signature" accept=".png,.jpg,.jpeg" class="w-full text-xs mt-0.5"></label>
                        <label class="block"><span class="text-[11px] text-slate-500">Official Seal (Optional)</span><input type="file" name="seal" accept=".png,.jpg,.jpeg" class="w-full text-xs mt-0.5"></label>
                    </div>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_approved" value="1"> Mark signatory as officially approved</label>
                    <button type="submit" class="rounded-lg bg-[#14532D] text-white px-4 py-1.5 font-semibold">Add Signatory</button>
                </form>
            @endcan
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @forelse($signatories as $s)
                    <div class="py-2.5 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p>
                                    <strong>{{ $s->name }}</strong> — {{ $s->title }}
                                    @if(!$s->is_active)
                                        <span class="ml-1 rounded bg-slate-200 dark:bg-slate-800 px-1.5 py-0.5 text-[10px] font-semibold">INACTIVE</span>
                                    @endif
                                </p>
                                <p class="text-[11px] text-slate-500">
                                    Signature file: {{ $s->signature_path ? 'Uploaded (Private)' : 'None' }}
                                    &bull; Seal: {{ $s->seal_path ? 'Uploaded' : 'None' }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="font-semibold {{ $s->is_approved ? 'text-emerald-600' : 'text-amber-600' }}">{{ $s->is_approved ? 'Approved' : 'Draft' }}</span>
                                @if(!$s->is_approved && auth()->user()->can('certificates.approve_templates'))
                                    <form method="POST" action="{{ route('admin.certificates.signatories.approve', $s) }}">
                                        @csrf
                                        <button type="submit" class="rounded bg-[#14532D] text-white px-2 py-0.5 text-[11px] font-semibold">Approve</button>
                                    </form>
                                @endif
                                @can('certificates.approve_templates')
                                    <form method="POST" action="{{ route('admin.certificates.signatories.toggle', $s) }}">
                                        @csrf
                                        <button type="submit" class="rounded border border-slate-300 dark:border-slate-700 px-2 py-0.5 text-[11px] font-semibold">
                                            {{ $s->is_active ? 'Deactivate' : 'Reactivate' }}
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </div>
                        @can('certificates.approve_templates')
                            <details class="rounded-lg bg-slate-50 dark:bg-slate-950/60 p-2">
                                <summary class="cursor-pointer text-[11px] font-semibold text-[#14532D] dark:text-emerald-400">Edit / Replace Signatory Assets</summary>
                                <form method="POST" action="{{ route('admin.certificates.signatories.update', $s) }}" enctype="multipart/form-data" class="mt-2 space-y-2">
                                    @csrf
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="text" name="name" value="{{ $s->name }}" required class="rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">
                                        <input type="text" name="title" value="{{ $s->title }}" required class="rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1">
                                    </div>
                                    <div class="grid grid-cols-2 gap-2">
                                        <input type="file" name="signature" accept=".png,.jpg,.jpeg" class="text-[11px]">
                                        <input type="file" name="seal" accept=".png,.jpg,.jpeg" class="text-[11px]">
                                    </div>
                                    <label class="flex items-center gap-1.5 text-[11px]"><input type="checkbox" name="reapprove" value="1" @checked($s->is_approved)> Confirm approval for updated signatory</label>
                                    <button type="submit" class="rounded bg-[#14532D] text-white px-3 py-1 text-[11px] font-semibold">Save Changes</button>
                                </form>
                            </details>
                        @endcan
                    </div>
                @empty
                    <p class="text-slate-500">No signatories configured yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Pending Document Retry Queue --}}
    @if(auth()->user()->can('certificates.issue') && $pendingMembers->isNotEmpty())
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-amber-200 dark:border-amber-800 p-6">
            <h2 class="font-bold text-base mb-1">Members with Pending Credentials (Retry Queue)</h2>
            <p class="text-xs text-slate-500 mb-4">Active members whose Certificate or ID Card could not be auto-issued at registration because a template or signatory was pending approval.</p>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                @foreach($pendingMembers as $pm)
                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $pm->display_name }} <span class="font-mono text-xs text-slate-500">({{ $pm->registration_number }})</span></p>
                            <p class="text-xs text-slate-500">
                                Certificate: <strong class="{{ $pm->activeCertificate ? 'text-emerald-600' : 'text-amber-600' }}">{{ $pm->activeCertificate ? 'Issued' : 'Pending' }}</strong>
                                &bull; ID Card: <strong class="{{ $pm->activeIdCard ? 'text-emerald-600' : 'text-amber-600' }}">{{ $pm->activeIdCard ? 'Issued' : 'Pending' }}</strong>
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if(!$pm->activeCertificate)
                                <form method="POST" action="{{ route('admin.certificates.members.issue', $pm) }}">
                                    @csrf
                                    <input type="hidden" name="target" value="certificate">
                                    <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 text-xs font-semibold">Retry Certificate</button>
                                </form>
                            @endif
                            @if(!$pm->activeIdCard)
                                <form method="POST" action="{{ route('admin.certificates.members.issue', $pm) }}">
                                    @csrf
                                    <input type="hidden" name="target" value="id_card">
                                    <button type="submit" class="rounded-lg bg-[#16A34A] text-white px-3 py-1 text-xs font-semibold">Retry ID Card</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-3">{{ $pendingMembers->links() }}</div>
        </div>
    @endif

    {{-- Issue / Reissue Credentials to Active Member --}}
    @if($canIssueProduction && auth()->user()->can('certificates.issue') && $activeMembers->isNotEmpty())
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-3">Issue or Reissue Membership Certificate &amp; ID Card</h2>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                @foreach($activeMembers as $am)
                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $am->display_name }} <span class="font-mono text-xs text-slate-500">({{ $am->registration_number }})</span></p>
                            <p class="text-xs text-slate-500">{{ ucfirst($am->applicant_type) }} &bull; Cert: {{ $am->activeCertificate?->certificate_number ?? 'Pending' }} &bull; ID: {{ $am->activeIdCard?->card_number ?? 'Pending' }}</p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <form method="POST" action="{{ route('admin.certificates.members.issue', $am) }}">
                                @csrf
                                <input type="hidden" name="target" value="all">
                                <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 text-xs font-semibold">Issue Ready</button>
                            </form>
                            <form method="POST" action="{{ route('admin.certificates.members.issue', $am) }}">
                                @csrf
                                <input type="hidden" name="target" value="all">
                                <input type="hidden" name="reissue" value="1">
                                <button type="submit" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1 text-xs font-semibold">Reissue (New Version)</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $activeMembers->links() }}</div>
        </div>
    @endif

    {{-- Issued Certificates --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="font-bold text-base mb-4">Issued Membership Certificates</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
            @forelse($certificates as $cert)
                <div class="py-3 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $cert->member->display_name }} <span class="font-mono text-xs text-slate-500">({{ $cert->certificate_number }})</span></p>
                        <p class="text-xs text-slate-500">Status: <strong>{{ strtoupper($cert->status) }}</strong> &bull; Issued {{ $cert->issued_at->format('d M Y') }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ route('admin.certificates.preview', $cert) }}" target="_blank" class="rounded-lg border border-slate-300 dark:border-slate-700 px-2.5 py-1 text-xs font-semibold">Preview PDF</a>
                        @if($cert->status === 'active' && auth()->user()->can('certificates.revoke'))
                            <form method="POST" action="{{ route('admin.certificates.revoke', $cert) }}" class="flex items-center gap-1.5">
                                @csrf
                                <input type="text" name="reason" required placeholder="Revocation reason" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1 text-xs">
                                <button type="submit" class="rounded-lg bg-rose-600 text-white px-2.5 py-1 text-xs font-semibold">Revoke</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">No certificates issued yet.</p>
            @endforelse
        </div>
        <div class="mt-4">{{ $certificates->links() }}</div>
    </div>

    {{-- Signatory Change History --}}
    @if($signatoryHistory->isNotEmpty())
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-3">Signatory Lifecycle Audit History</h2>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @foreach($signatoryHistory as $log)
                    <div class="py-2 flex items-center justify-between gap-3">
                        <span><strong class="font-mono text-[#14532D] dark:text-emerald-400">{{ $log->event }}</strong> by {{ $log->actor_name }}</span>
                        <span class="text-slate-400">{{ $log->created_at->format('d M Y H:i') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>
@endsection
