@extends('layouts.public')
@section('title', 'Sign In — ABSID Membership Portal')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <div class="text-center mb-6">
            <div class="mx-auto h-12 w-12 rounded-xl bg-[#14532D] text-[#FACC15] flex items-center justify-center mb-3">
                <i data-lucide="log-in" class="w-6 h-6"></i>
            </div>
            <h1 class="text-2xl font-bold text-[#0F172A]">Sign In to ABSID Portal</h1>
            <p class="text-sm text-slate-600 mt-1">Access your application tracker, member dashboard, or administrative workspace.</p>
        </div>

        @if($errors->any())
            <div role="alert" class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#16A34A] focus:ring-2 focus:ring-emerald-100">
            </div>

            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#14532D] hover:underline">Forgot password?</a>
                </div>
                <input id="password" name="password" type="password" required autocomplete="current-password"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#16A34A] focus:ring-2 focus:ring-emerald-100">
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[#14532D]">
                Keep me signed in on this device
            </label>

            <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm transition shadow-xs">
                Sign In
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            New to ABSID?
            <a href="{{ route('register') }}" class="font-semibold text-[#14532D] hover:underline">Create an applicant account</a>
        </p>
    </div>
</div>
@endsection
