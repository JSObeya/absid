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
                    <div class="rounded-xl border border-slate-200 dark:border-slate-700 p-4 space-y-3" x-data="{ copied: false }">
                        <div>
                            <h3 class="font-bold text-sm">Option 2: Direct Bank Transfer (Alternative to Paystack)</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Prefer bank transfer? Pay directly into the official ABSID account below and upload your transfer receipt.</p>
                        </div>

                        @if(!empty($bankDetails['bank_name']) || !empty($bankDetails['account_number']))
                            <div class="rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 p-3.5 text-xs space-y-1.5">
                                @if(!empty($bankDetails['bank_name']))
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-500 dark:text-slate-400">Bank Name:</span>
                                        <strong class="text-slate-900 dark:text-white text-right">{{ $bankDetails['bank_name'] }}</strong>
                                    </div>
                                @endif
                                @if(!empty($bankDetails['account_name']))
                                    <div class="flex justify-between gap-2">
                                        <span class="text-slate-500 dark:text-slate-400">Account Name:</span>
                                        <strong class="text-slate-900 dark:text-white text-right">{{ $bankDetails['account_name'] }}</strong>
                                    </div>
                                @endif
                                @if(!empty($bankDetails['account_number']))
                                    <div class="flex items-center justify-between gap-2 pt-1 border-t border-emerald-200/70 dark:border-emerald-800/70">
                                        <span class="text-slate-500 dark:text-slate-400">Account Number:</span>
                                        <div class="flex items-center gap-2">
                                            <strong class="font-mono text-sm tracking-wider text-[#14532D] dark:text-emerald-300">{{ $bankDetails['account_number'] }}</strong>
                                            <button type="button"
                                                    @click="navigator.clipboard?.writeText(@js($bankDetails['account_number'])); copied = true; setTimeout(() => copied = false, 2000)"
                                                    class="rounded-md bg-white dark:bg-slate-900 border border-emerald-300 dark:border-emerald-700 px-2 py-0.5 text-[11px] font-semibold text-[#14532D] dark:text-emerald-300 hover:bg-emerald-100">
                                                <span x-show="!copied">Copy</span>
                                                <span x-show="copied" x-cloak>Copied!</span>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                                <p class="pt-1.5 text-[11px] text-slate-600 dark:text-slate-300">
                                    <strong>Narration / Reference:</strong> Use <span class="font-mono font-semibold">{{ $invoice->invoice_number }}</span> or your full name.
                                </p>
                                @if(!empty($bankDetails['instructions']))
                                    <p class="text-[11px] text-slate-700 dark:text-slate-300 whitespace-pre-line">{{ $bankDetails['instructions'] }}</p>
                                @endif
                            </div>
                        @else
                            <div class="rounded-xl bg-slate-50 dark:bg-slate-950 border border-dashed border-slate-300 dark:border-slate-700 p-3 text-xs text-slate-600 dark:text-slate-400">
                                Official association bank account details will appear here once configured by the ABSID Administration. If you already have the official account details from the Secretariat, you may upload your transfer receipt below.
                            </div>
                        @endif

                        @php
                            $pendingManual = $invoice->payments->firstWhere('status', \App\Enums\PaymentStatus::PendingReview);
                        @endphp
                        @if($pendingManual)
                            <div class="rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 px-3 py-2 text-xs text-amber-900 dark:text-amber-200">
                                <strong>Transfer Proof Received ({{ $pendingManual->reference }}):</strong> Awaiting Finance Officer verification.
                            </div>
                        @endif

                        <form method="POST" action="{{ route('payments.manual', $invoice) }}" enctype="multipart/form-data" class="space-y-2">
                            @csrf
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 dark:text-slate-400 mb-1">Upload Transfer Receipt / Proof (PDF, JPG, PNG)</label>
                                <input type="file" name="evidence" required accept="image/*,application/pdf" class="w-full text-xs">
                            </div>
                            <input type="text" name="evidence_notes" placeholder="Transfer reference / sender name / bank used" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5 text-xs">
                            <button type="submit" class="rounded-lg border border-[#14532D] text-[#14532D] dark:text-emerald-400 font-semibold px-3.5 py-1.5 text-xs hover:bg-emerald-50 dark:hover:bg-emerald-950/50">
                                Submit Bank Transfer Proof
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
