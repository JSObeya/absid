@extends('layouts.dashboard')
@section('title', 'Payments & Financial Management — ABSID Admin')
@section('page_title', 'Finance, Payments & Fee Schedules')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs text-slate-500">Verified Total Revenue</p>
            <p class="text-2xl font-extrabold text-[#14532D] dark:text-emerald-400 mt-1">₦{{ number_format($totalVerifiedKobo / 100, 2) }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs text-slate-500">Manual Transfers Awaiting Review</p>
            <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $pendingManualCount }}</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5 flex items-center justify-between">
            <div>
                <p class="text-xs text-slate-500">Financial Reports</p>
                <p class="text-sm font-semibold mt-1">Export reconciled ledger</p>
            </div>
            <a href="{{ route('admin.finance.export.csv') }}" class="rounded-xl bg-[#14532D] text-white px-4 py-2 text-xs font-semibold">Export CSV</a>
        </div>
    </div>

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 dark:bg-slate-950 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Reference</th>
                    <th class="px-5 py-3">Payer &amp; Invoice</th>
                    <th class="px-5 py-3">Provider</th>
                    <th class="px-5 py-3">Amount</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                @forelse($payments as $p)
                    <tr>
                        <td class="px-5 py-3 font-mono text-xs">{{ $p->reference }}</td>
                        <td class="px-5 py-3">
                            <p class="font-semibold">{{ $p->user?->name }}</p>
                            <p class="text-xs text-slate-500">{{ $p->invoice?->description }}</p>
                        </td>
                        <td class="px-5 py-3 text-xs">{{ $p->provider->label() }}</td>
                        <td class="px-5 py-3 font-bold">{{ $p->formattedAmount() }}</td>
                        <td class="px-5 py-3"><span class="rounded-full bg-slate-100 dark:bg-slate-800 px-2.5 py-1 text-xs font-semibold">{{ $p->status->label() }}</span></td>
                        <td class="px-5 py-3 text-right space-x-2">
                            @if($p->evidence_path)
                                <a href="{{ route('files.private.payment-evidence', $p) }}" class="text-xs font-semibold text-[#14532D] hover:underline">Proof</a>
                            @endif
                            @if($p->status === \App\Enums\PaymentStatus::PendingReview && auth()->user()->can('finance.verify_manual_payment'))
                                <form method="POST" action="{{ route('admin.finance.payments.approve', $p) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="rounded-lg bg-emerald-600 text-white px-2.5 py-1 text-xs font-semibold">Verify</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No payment transactions recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div>{{ $payments->links() }}</div>

    @can('finance.manage_fee_schedules')
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-3">Governed Fee Schedules (Historical Invoices Preserved)</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @foreach($categories as $cat)
                    @php $fee = $cat->activeFeeSchedule; @endphp
                    <form method="POST" action="{{ route('admin.finance.fee-schedules.update', $cat) }}" class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 space-y-2 text-xs">
                        @csrf
                        <p class="font-bold text-sm">{{ $cat->name }} ({{ $cat->code }})</p>
                        <input type="number" name="application_fee_ngn" value="{{ $fee ? $fee->application_fee_kobo / 100 : 0 }}" required class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5" placeholder="App Fee (NGN)">
                        <input type="number" name="registration_fee_ngn" value="{{ $fee ? $fee->registration_fee_kobo / 100 : 10000 }}" required class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5" placeholder="Reg Fee (NGN)">
                        <input type="date" name="effective_from" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5">
                        <input type="text" name="approval_reference" required placeholder="Council Approval Ref" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-1.5">
                        <button type="submit" class="w-full rounded-lg bg-[#14532D] text-white font-semibold py-1.5">Update Schedule</button>
                    </form>
                @endforeach
            </div>
        </div>
    @endcan
</div>
@endsection
