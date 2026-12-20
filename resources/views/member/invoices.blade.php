@extends('layouts.dashboard')
@section('title', 'Invoices & Payment Receipts — ABSID')
@section('page_title', 'Invoices, Payments & Receipts')

@section('content')
<div class="space-y-6">
    @if($sandboxMode)
        <div class="rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
            <strong>Sandbox Mode Active:</strong> Online payment gateways are operating in test/sandbox mode. No live financial charges will be processed until live credentials are approved and configured.
        </div>
    @endif

    @forelse($invoices as $invoice)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="font-mono text-xs text-slate-500">{{ $invoice->invoice_number }}</span>
                    <h2 class="text-lg font-bold mt-0.5">{{ $invoice->description }}</h2>
                    <p class="text-xs text-slate-500 mt-1">
                        Type: {{ $invoice->invoice_type->label() }} &bull;
                        Status: <strong class="uppercase">{{ $invoice->status->label() }}</strong>
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-2xl font-extrabold text-[#14532D] dark:text-emerald-400">{{ $invoice->formattedAmount() }}</p>
                    @if($invoice->receipt)
                        <a href="{{ route('member.receipts.download', $invoice->receipt) }}" class="inline-flex items-center gap-1 mt-2 rounded-lg bg-emerald-50 dark:bg-emerald-950 text-[#14532D] dark:text-emerald-300 px-3 py-1.5 text-xs font-semibold hover:underline">
                            Download Official Receipt (PDF)
                        </a>
                    @endif
                </div>
            </div>

            @if($invoice->status === \App\Enums\InvoiceStatus::Unpaid)
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-4 border-t border-slate-200 dark:border-slate-800">
                    {{-- Online Checkout --}}
                    <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-4">
                        <h3 class="font-bold text-sm mb-2">Pay Online (Instant Verification)</h3>
                        <p class="text-xs text-slate-500 mb-3">Server-verified checkout in Nigerian Naira (NGN).</p>
                        <div class="flex flex-wrap gap-2">
                            @if(config('absid.payments.paystack.enabled', true))
                                <form method="POST" action="{{ route('payments.online', $invoice) }}">
                                    @csrf
                                    <input type="hidden" name="provider" value="paystack">
                                    <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-4 py-2 text-sm transition">
                                        Pay {{ $invoice->formattedAmount() }} via Paystack
                                    </button>
                                </form>
                            @endif
                            @if(config('absid.payments.flutterwave.enabled', false))
                                <form method="POST" action="{{ route('payments.online', $invoice) }}">
                                    @csrf
                                    <input type="hidden" name="provider" value="flutterwave">
                                    <button type="submit" class="rounded-xl border border-[#14532D] text-[#14532D] dark:text-emerald-400 font-semibold px-4 py-2 text-sm hover:bg-emerald-50 transition">
                                        Pay via Flutterwave
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    {{-- Manual Bank Transfer Proof --}}
                    <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-4">
                        <h3 class="font-bold text-sm mb-2">Manual Bank Transfer Verification</h3>
                        @if($bankDetails['bank_name'] && $bankDetails['account_number'])
                            <p class="text-xs text-slate-600 dark:text-slate-300 mb-2">
                                <strong>{{ $bankDetails['bank_name'] }}</strong> &bull; {{ $bankDetails['account_name'] }} &bull; <span class="font-mono">{{ $bankDetails['account_number'] }}</span>
                            </p>
                        @else
                            <p class="text-xs text-slate-500 mb-2">Upload bank transfer receipt/evidence once you receive official association account instructions.</p>
                        @endif
                        <form method="POST" action="{{ route('payments.manual', $invoice) }}" enctype="multipart/form-data" class="space-y-2">
                            @csrf
                            <input type="file" name="evidence" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs">
                            <input type="text" name="evidence_notes" placeholder="Transfer reference / sender name" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5 text-xs">
                            <button type="submit" class="rounded-lg border border-[#14532D] text-[#14532D] dark:text-emerald-400 font-semibold px-3.5 py-1.5 text-xs hover:bg-emerald-50">
                                Upload Transfer Proof
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    @empty
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center text-sm text-slate-500">
            No invoices have been generated for your account yet.
        </div>
    @endforelse
</div>
@endsection
