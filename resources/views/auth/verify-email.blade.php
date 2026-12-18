@extends('layouts.public')
@section('title', 'Verify Your Email — ABSID')

@section('content')
<div class="max-w-lg mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 text-center">
        <div class="mx-auto h-12 w-12 rounded-xl bg-emerald-50 text-[#14532D] flex items-center justify-center mb-4">
            <i data-lucide="mail-check" class="w-6 h-6"></i>
        </div>
        <h1 class="text-2xl font-bold text-[#0F172A]">Verify Your Email Address</h1>
        <p class="text-sm text-slate-600 mt-2 leading-relaxed">
            Before starting your ABSID membership application, please click the verification link we sent to
            <strong class="text-[#0F172A]">{{ auth()->user()->email }}</strong>.
        </p>

        <form method="POST" action="{{ route('verification.send') }}" class="mt-6">
            @csrf
            <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-5 py-2.5 text-sm transition">
                Resend Verification Email
            </button>
        </form>
    </div>
</div>
@endsection
