@extends('layouts.public')
@section('title', 'Reset Password — ABSID')

@section('content')
<div class="max-w-md mx-auto px-4 py-14">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8">
        <h1 class="text-2xl font-bold text-[#0F172A]">Forgot Your Password?</h1>
        <p class="text-sm text-slate-600 mt-1 mb-5">Enter your email address and we will send you a password reset link.</p>

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold py-2.5 text-sm transition">
                Send Password Reset Link
            </button>
        </form>
    </div>
</div>
@endsection
