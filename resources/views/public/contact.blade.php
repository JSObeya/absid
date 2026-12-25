@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Contact ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Contact the Secretariat of the Association of Benue Solar Installers and Dealers (ABSID).'))

@section('content')
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-8">
        <h1 class="text-2xl font-extrabold text-[#0F172A]">{{ $cmsPage?->title ?: 'Contact ABSID Secretariat' }}</h1>
        <p class="text-sm text-slate-600 mt-1 mb-6">{{ $cmsPage?->excerpt ?: 'Have a question about membership, training, partnerships, or verification? Send us a message below.' }}</p>
        @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
            <div class="mb-6 rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm text-slate-700 prose-absid">
                {!! $cmsPage->sanitizedBody() !!}
            </div>
        @endif

        <form method="POST" action="{{ route('contact.store') }}" class="space-y-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="c_name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                    <input id="c_name" type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="c_email" class="block text-sm font-medium text-slate-700 mb-1">Email Address</label>
                    <input id="c_email" type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="c_phone" class="block text-sm font-medium text-slate-700 mb-1">Phone Number (optional)</label>
                    <input id="c_phone" type="text" name="phone" value="{{ old('phone') }}" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
                <div>
                    <label for="c_subject" class="block text-sm font-medium text-slate-700 mb-1">Subject</label>
                    <input id="c_subject" type="text" name="subject" value="{{ old('subject') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                </div>
            </div>
            <div>
                <label for="c_message" class="block text-sm font-medium text-slate-700 mb-1">Message</label>
                <textarea id="c_message" name="message" rows="5" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">{{ old('message') }}</textarea>
            </div>
            <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-6 py-2.5 text-sm transition">
                Send Message
            </button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 h-fit space-y-4">
        <h2 class="text-base font-bold text-[#0F172A]">Official Contact Information</h2>
        @if($absidBrand['contact_approved'] && ($absidBrand['contact_address'] || $absidBrand['contact_email'] || $absidBrand['contact_phone']))
            <dl class="space-y-3 text-sm text-slate-700">
                @if($absidBrand['contact_address'])<div><dt class="text-xs text-slate-500">Address</dt><dd>{{ $absidBrand['contact_address'] }}</dd></div>@endif
                @if($absidBrand['contact_email'])<div><dt class="text-xs text-slate-500">Email</dt><dd>{{ $absidBrand['contact_email'] }}</dd></div>@endif
                @if($absidBrand['contact_phone'])<div><dt class="text-xs text-slate-500">Phone</dt><dd>{{ $absidBrand['contact_phone'] }}</dd></div>@endif
                @if($absidBrand['contact_hours'])<div><dt class="text-xs text-slate-500">Office Hours</dt><dd>{{ $absidBrand['contact_hours'] }}</dd></div>@endif
            </dl>
        @else
            <p class="text-sm text-slate-500">Official physical address and telephone details will be published here once confirmed and approved in System Settings.</p>
        @endif
    </div>
</div>
@endsection
