@extends('layouts.dashboard')
@section('title', 'Confidential Welfare Cases — ABSID Admin')
@section('page_title', 'Confidential Welfare Case Management')

@section('content')
<div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
    <div class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-3 text-xs text-amber-900 dark:text-amber-200">
        <strong>Strict Confidentiality &amp; Separation of Duties:</strong> Welfare Officer reviews/approves cases; Finance Officer separately authorizes financial disbursements. Beneficiary data is never published.
    </div>

    <div class="divide-y divide-slate-200 dark:divide-slate-800 text-sm">
        @forelse($cases as $case)
            <div class="py-4 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="font-bold">{{ $case->summary }} <span class="font-mono text-xs text-slate-500">({{ $case->reference }})</span></p>
                        <p class="text-xs text-slate-500">Member: {{ $case->member->display_name }} ({{ $case->member->registration_number }}) &bull; Status: <strong class="uppercase">{{ str_replace('_', ' ', $case->status) }}</strong></p>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">{{ $case->details }}</p>
                    </div>
                    @if($case->supporting_document_path)
                        <a href="{{ route('files.private.welfare-doc', $case) }}" class="text-xs font-semibold text-[#14532D] hover:underline">Private Supporting Doc</a>
                    @endif
                </div>

                @if(in_array($case->status, ['submitted', 'under_review']) && auth()->user()->can('welfare.review_approve'))
                    <form method="POST" action="{{ route('admin.welfare.review', $case) }}" class="flex flex-wrap gap-2 items-center">
                        @csrf
                        <select name="decision" class="rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs">
                            <option value="approved">Approve Assistance</option>
                            <option value="under_review">Mark Under Review</option>
                            <option value="rejected">Reject</option>
                        </select>
                        <input type="number" name="approved_amount_ngn" placeholder="Approved NGN" class="w-32 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs">
                        <input type="text" name="internal_notes" placeholder="Confidential review notes" class="flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs">
                        <button type="submit" class="rounded-lg bg-[#14532D] text-white px-3 py-1.5 text-xs font-semibold">Record Review</button>
                    </form>
                @endif

                @if($case->status === 'approved' && auth()->user()->can('welfare.authorize_disbursement'))
                    <form method="POST" action="{{ route('admin.welfare.disburse', $case) }}" class="flex flex-wrap gap-2 items-center">
                        @csrf
                        <input type="text" name="disbursement_reference" required placeholder="Bank / Voucher Disbursement Ref" class="flex-1 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5 text-xs">
                        <button type="submit" class="rounded-lg bg-emerald-600 text-white px-3 py-1.5 text-xs font-semibold">Authorize Disbursement</button>
                    </form>
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500 py-4">No welfare cases recorded.</p>
        @endforelse
    </div>
    <div class="mt-4">{{ $cases->links() }}</div>
</div>
@endsection
