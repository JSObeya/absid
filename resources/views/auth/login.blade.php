@extends('layouts.public')
@section('title', 'Sign In — ABSID Membership Portal')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <div class="text-center mb-6">
            <img src="{{ $absidBrand['logo_url'] }}" alt="ABSID Official Logo" class="mx-auto h-16 w-16 object-contain mb-3">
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

            <div x-data="{ showPassword: false }">
                <div class="flex items-center justify-between mb-1">
                    <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
                    <a href="{{ route('password.request') }}" class="text-xs font-medium text-[#14532D] hover:underline">Forgot password?</a>
                </div>
                <div class="relative">
                    <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required autocomplete="current-password"
                           class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2.5 text-sm focus:border-[#16A34A] focus:ring-2 focus:ring-emerald-100">
                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Hide password' : 'Show password'"
                            :aria-pressed="showPassword.toString()"
                            class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-[#14532D] focus:outline-none focus:text-[#14532D]">
                        <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                            <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                            <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                            <path d="m2 2 20 20"/>
                        </svg>
                    </button>
                </div>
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
