@extends('layouts.dashboard')
@section('title', 'Certificates, Templates & Signatories — ABSID Admin')
@section('page_title', 'Certificates, ID Cards & Authorized Signatories')

@section('content')
<div class="space-y-6">
    @if(!$canIssueProduction)
        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-4 text-sm text-amber-900 dark:text-amber-200">
            <strong>Production Issuance Gate Active:</strong> Approve at least one Certificate Template and one Authorized Signatory below before certificates and ID cards can be issued.
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Document Templates --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-4">Document Templates</h2>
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
                    <input type="file" name="signature" accept=".png,.jpg,.jpeg" class="w-full text-xs">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_approved" value="1"> Mark signatory as officially approved</label>
                    <button type="submit" class="rounded-lg bg-[#14532D] text-white px-4 py-1.5 font-semibold">Add Signatory</button>
                </form>
            @endcan
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
                @forelse($signatories as $s)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <span><strong>{{ $s->name }}</strong> — {{ $s->title }}</span>
                        <div class="flex items-center gap-2">
                            <span class="font-semibold {{ $s->is_approved ? 'text-emerald-600' : 'text-amber-600' }}">{{ $s->is_approved ? 'Approved' : 'Draft' }}</span>
                            @if(!$s->is_approved && auth()->user()->can('certificates.approve_templates'))
                                <form method="POST" action="{{ route('admin.certificates.signatories.approve', $s) }}">
                                    @csrf
                                    <button type="submit" class="rounded bg-[#14532D] text-white px-2 py-0.5 text-[11px] font-semibold">Approve</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-slate-500">No signatories configured yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Issue / Reissue Credentials to Active Member --}}
    @if($canIssueProduction && auth()->user()->can('certificates.issue') && $activeMembers->isNotEmpty())
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-3">Issue or Reissue Membership Certificate &amp; ID Card</h2>
            <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
                @foreach($activeMembers->take(15) as $am)
                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold">{{ $am->display_name }} <span class="font-mono text-xs text-slate-500">({{ $am->registration_number }})</span></p>
                        </div>
                        <div class="flex gap-2">
                            <form method="POST" action="{{ route('admin.certificates.members.issue', $am) }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1 text-xs font-semibold">Issue</button>
                            </form>
                            <form method="POST" action="{{ route('admin.certificates.members.issue', $am) }}">
                                @csrf
                                <input type="hidden" name="reissue" value="1">
                                <button type="submit" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-1 text-xs font-semibold">Reissue (New Version)</button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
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
</div>
@endsection
