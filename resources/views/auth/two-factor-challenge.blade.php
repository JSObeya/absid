@extends('layouts.public')
@section('title', 'Two-Factor Authentication — ABSID')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <div class="text-center mb-5">
            <div class="mx-auto h-12 w-12 rounded-xl bg-emerald-50 text-[#14532D] flex items-center justify-center mb-3">
                <i data-lucide="shield-check" class="w-6 h-6"></i>
            </div>
            <h1 class="text-xl font-bold text-[#0F172A]">Two-Factor Verification</h1>
            <p class="text-sm text-slate-600 mt-1">Enter the 6-digit code from your authenticator app or a recovery code.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('two-factor.challenge.verify') }}" class="space-y-4">
            @csrf
            <div>
                <label for="code" class="block text-sm font-medium text-slate-700 mb-1">Verification Code</label>
                <input id="code" name="code" type="text" required autofocus placeholder="123456"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-center text-lg tracking-widest font-mono">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm transition">
                Verify &amp; Continue
            </button>
        </form>
    </div>
</div>
@endsection
