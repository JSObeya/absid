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
            <a href="{{ route('admin.finance.export.csv', request()->query()) }}" class="rounded-xl bg-[#14532D] text-white px-4 py-2 text-xs font-semibold">Export Filtered CSV</a>
        </div>
    </div>

    {{-- Finance Filter Bar --}}
    <form method="GET" action="{{ route('admin.finance.index') }}" class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 grid grid-cols-1 sm:grid-cols-6 gap-2.5 text-xs">
        <select name="status" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-2">
            <option value="">All Statuses</option>
            @foreach(\App\Enums\PaymentStatus::cases() as $ps)
                <option value="{{ $ps->value }}" @selected(request('status') === $ps->value)>{{ $ps->label() }}</option>
            @endforeach
        </select>
        <select name="provider" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-2">
            <option value="">All Methods</option>
            @foreach(\App\Enums\PaymentProvider::cases() as $pr)
                <option value="{{ $pr->value }}" @selected(request('provider') === $pr->value)>{{ $pr->label() }}</option>
            @endforeach
        </select>
        <select name="type" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-2">
            <option value="">All Payment Types</option>
            @foreach(\App\Enums\InvoiceType::cases() as $it)
                <option value="{{ $it->value }}" @selected(request('type') === $it->value)>{{ $it->label() }}</option>
            @endforeach
        </select>
        <input type="date" name="from" value="{{ request('from') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-2">
        <input type="date" name="to" value="{{ request('to') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2.5 py-2">
        <button type="submit" class="rounded-xl bg-[#14532D] text-white font-semibold py-2 px-3">Filter Ledger</button>
    </form>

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
                                <form method="POST" action="{{ route('admin.finance.payments.reject', $p) }}" class="inline-flex items-center gap-1 mt-1">
                                    @csrf
                                    <input type="text" name="reason" required placeholder="Reject reason" class="w-28 rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-2 py-1 text-[11px]">
                                    <button type="submit" class="rounded-lg bg-rose-600 text-white px-2 py-1 text-[11px] font-semibold">Reject</button>
                                </form>
                            @endif
                            @if($p->status === \App\Enums\PaymentStatus::Verified && auth()->user()->can('finance.create_adjustment'))
                                <details class="inline-block text-left">
                                    <summary class="cursor-pointer text-[11px] font-semibold text-amber-600 hover:underline">Adjust</summary>
                                    <form method="POST" action="{{ route('admin.finance.payments.adjustment', $p) }}" class="mt-2 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 space-y-1.5 w-52">
                                        @csrf
                                        <select name="adjustment_type" class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]">
                                            <option value="correction">Correction</option>
                                            <option value="reversal">Reversal</option>
                                            <option value="waiver">Waiver</option>
                                        </select>
                                        <input type="number" step="0.01" name="amount_ngn" required placeholder="Amount NGN (+/-)" class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]">
                                        <input type="text" name="reason" required minlength="10" placeholder="Audit reason (min 10 chars)" class="w-full rounded border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 py-1 text-[11px]">
                                        <button type="submit" class="w-full rounded bg-amber-600 text-white py-1 text-[11px] font-semibold">Record Adjustment</button>
                                    </form>
                                </details>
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

    @canany(['settings.manage', 'finance.manage_fee_schedules'])
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="font-bold text-base mb-1">Official Manual Bank Transfer Details</h2>
            <p class="text-xs text-slate-500 mb-4">Displayed to applicants on their Invoices &amp; Payments screen (and the Membership page) as an alternative to Paystack.</p>
            <form method="POST" action="{{ route('admin.finance.bank-details.update') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                @csrf
                <div>
                    <label for="fin_bank_name" class="block text-xs font-semibold mb-1">Bank Name</label>
                    <input id="fin_bank_name" type="text" name="bank_name" value="{{ old('bank_name', $bankDetails['bank_name'] ?? '') }}" placeholder="e.g. First Bank of Nigeria" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="fin_bank_account_name" class="block text-xs font-semibold mb-1">Account Name</label>
                    <input id="fin_bank_account_name" type="text" name="bank_account_name" value="{{ old('bank_account_name', $bankDetails['account_name'] ?? '') }}" placeholder="e.g. Association of Benue Solar Installers and Dealers" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">
                </div>
                <div>
                    <label for="fin_bank_account_number" class="block text-xs font-semibold mb-1">Account Number</label>
                    <input id="fin_bank_account_number" type="text" name="bank_account_number" value="{{ old('bank_account_number', $bankDetails['account_number'] ?? '') }}" placeholder="e.g. 0123456789" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm font-mono">
                </div>
                <div class="md:col-span-3">
                    <label for="fin_bank_instructions" class="block text-xs font-semibold mb-1">Transfer Instructions for Applicants (Optional)</label>
                    <textarea id="fin_bank_instructions" name="bank_instructions" rows="2" placeholder="e.g. Use your Invoice Number or Full Name as transfer narration, then upload your transfer receipt below for verification." class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3.5 py-2 text-sm">{{ old('bank_instructions', $bankDetails['instructions'] ?? '') }}</textarea>
                </div>
                <div class="md:col-span-3">
                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-5 py-2 text-xs transition">
                        Save Bank Transfer Details
                    </button>
                </div>
            </form>
        </div>
    @endcanany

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
