@extends('layouts.public')
@section('title', 'Become a Member — Create Account — ABSID')

@section('content')
<div class="max-w-lg mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <div class="mb-6">
            <div class="flex items-center gap-3 mb-3">
                <img src="{{ $absidBrand['logo_url'] }}" alt="ABSID Official Logo" class="h-12 w-12 object-contain shrink-0">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 text-[#14532D] px-3 py-1 text-xs font-semibold">
                    Step 1 of 7 &bull; Account Creation
                </span>
            </div>
            <h1 class="text-2xl font-bold text-[#0F172A]">Create Your ABSID Portal Account</h1>
            <p class="text-sm text-slate-600 mt-1">
                Register your account to select your membership category (Professional or Associate) and track your application.
            </p>
        </div>

        @if($errors->any())
            <div role="alert" class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name (or Authorized Representative)</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium text-slate-700 mb-1">Phone Number</label>
                    <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+234..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div x-data="{ showPassword: false }">
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <div class="relative">
                        <input id="password" name="password" :type="showPassword ? 'text' : 'password'" required autocomplete="new-password"
                               class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2.5 text-sm">
                        <button type="button" @click="showPassword = !showPassword" :aria-label="showPassword ? 'Hide password' : 'Show password'" :aria-pressed="showPassword.toString()"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-[#14532D]">
                            <svg x-show="!showPassword" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="showPassword" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-1">Min. 8 chars with uppercase, lowercase &amp; number.</p>
                </div>
                <div x-data="{ showConfirm: false }">
                    <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
                    <div class="relative">
                        <input id="password_confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" required autocomplete="new-password"
                               class="w-full rounded-xl border border-slate-300 pl-3.5 pr-11 py-2.5 text-sm">
                        <button type="button" @click="showConfirm = !showConfirm" :aria-label="showConfirm ? 'Hide confirm password' : 'Show confirm password'" :aria-pressed="showConfirm.toString()"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-[#14532D]">
                            <svg x-show="!showConfirm" xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg x-show="showConfirm" x-cloak xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg>
                        </button>
                    </div>
                </div>
            </div>

            <div class="rounded-xl bg-slate-50 border border-slate-200 p-3.5">
                <label class="flex items-start gap-2.5 text-xs text-slate-700 leading-relaxed">
                    <input type="checkbox" name="privacy_accepted" value="1" {{ old('privacy_accepted') ? 'checked' : '' }} required class="mt-0.5 rounded border-slate-300 text-[#14532D]">
                    <span>
                        I agree to the ABSID <a href="{{ route('page.show', 'privacy-policy') }}" target="_blank" class="text-[#14532D] font-semibold underline">Privacy Notice</a>
                        and <a href="{{ route('page.show', 'terms-of-use') }}" target="_blank" class="text-[#14532D] font-semibold underline">Terms of Use</a>, and confirm that membership is open without tribal or religious bias subject to the ABSID Constitution.
                    </span>
                </label>
            </div>

            <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm transition shadow-xs">
                Create Account &amp; Verify Email
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            Already have an account?
            <a href="{{ route('login') }}" class="font-semibold text-[#14532D] hover:underline">Sign in</a>
        </p>
    </div>
</div>
@endsection
