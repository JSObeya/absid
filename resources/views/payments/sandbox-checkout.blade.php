@extends('layouts.dashboard')
@section('title', 'Sandbox Payment Checkout — ABSID')
@section('page_title', 'Payment Gateway Sandbox Simulator')

@section('content')
<div class="max-w-lg mx-auto bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-7 space-y-5">
    <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
        <strong>SANDBOX / TEST MODE:</strong> This simulated checkout lets you test server-side payment verification without any real card charge. Never enter live card numbers here.
    </div>

    <div>
        <p class="text-xs text-slate-500 font-mono">Reference: {{ $payment->reference }}</p>
        <h2 class="text-xl font-bold mt-1">{{ $payment->invoice->description }}</h2>
        <p class="text-3xl font-extrabold text-[#14532D] dark:text-emerald-400 mt-2">{{ $payment->formattedAmount() }}</p>
        <p class="text-xs text-slate-500 mt-1">Provider: {{ $payment->provider->label() }} &bull; Currency: {{ $payment->currency }}</p>
    </div>

    <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-slate-200 dark:border-slate-800">
        <form method="POST" action="{{ route('payments.sandbox.complete', $payment->reference) }}" class="flex-1">
            @csrf
            <input type="hidden" name="outcome" value="success">
            <button type="submit" class="w-full rounded-xl bg-[#16A34A] hover:bg-emerald-600 text-white font-bold py-3 text-sm transition">
                Simulate Successful Payment
            </button>
        </form>
        <form method="POST" action="{{ route('payments.sandbox.complete', $payment->reference) }}">
            @csrf
            <input type="hidden" name="outcome" value="failed">
            <button type="submit" class="w-full rounded-xl border border-rose-300 text-rose-600 font-semibold px-4 py-3 text-sm hover:bg-rose-50 transition">
                Simulate Failure
            </button>
        </form>
    </div>
</div>
@endsection
