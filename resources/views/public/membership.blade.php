@extends('layouts.public')
@section('title', 'Membership Categories, Fees & Tracking — ABSID')

@section('content')
<div class="bg-[#0F172A] text-white py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Join ABSID</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold mt-2">Membership Categories, Eligibility &amp; Fees</h1>
            <p class="text-slate-300 mt-2 max-w-2xl text-sm sm:text-base">
                Open to individuals and business entities engaged in or connected with solar and renewable-energy products and services in Nigeria, without bias to tribal or religious affiliation.
            </p>
        </div>
        <a href="{{ route('register') }}" class="shrink-0 inline-flex items-center gap-2 rounded-xl bg-[#16A34A] hover:bg-emerald-500 px-6 py-3.5 text-sm font-bold text-white transition">
            Start Membership Application
        </a>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">
    {{-- Official Fee Schedule Table --}}
    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
        <div class="p-6 border-b border-slate-200">
            <h2 class="text-xl font-bold text-[#0F172A]">Official Membership Fee Schedule (NGN)</h2>
            <p class="text-sm text-slate-600 mt-1">Application fees are non-refundable. The one-time registration fee becomes payable strictly after formal approval.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-slate-600 text-xs uppercase">
                    <tr>
                        <th class="px-6 py-3.5">Category</th>
                        <th class="px-6 py-3.5">Eligibility</th>
                        <th class="px-6 py-3.5">Application Fee</th>
                        <th class="px-6 py-3.5">Registration Fee (Post-Approval)</th>
                        <th class="px-6 py-3.5">Total Initial</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($categories as $cat)
                        @php $fee = $cat->activeFeeSchedule; @endphp
                        <tr>
                            <td class="px-6 py-4 font-bold text-[#0F172A]">
                                {{ $cat->name }}
                                <span class="block text-xs font-normal text-slate-500">Code: {{ $cat->code }}</span>
                            </td>
                            <td class="px-6 py-4 text-slate-600 max-w-md">{{ $cat->eligibility_summary }}</td>
                            <td class="px-6 py-4 font-semibold">{{ $fee ? \App\Models\MembershipFeeSchedule::formatNgn($fee->application_fee_kobo) : '—' }}</td>
                            <td class="px-6 py-4 font-semibold">{{ $fee ? \App\Models\MembershipFeeSchedule::formatNgn($fee->registration_fee_kobo) : '—' }}</td>
                            <td class="px-6 py-4 font-extrabold text-[#14532D]">{{ $fee ? \App\Models\MembershipFeeSchedule::formatNgn($fee->totalInitialKobo()) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Application Status Tracker --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-8">
        <h2 class="text-xl font-bold text-[#0F172A]">Track Application Status</h2>
        <p class="text-sm text-slate-600 mt-1 mb-4">Enter your application reference (e.g., <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">ABSID-APP-2026-XXXXXX</code>) to check its current stage.</p>
        <form method="GET" action="{{ route('membership.info') }}" class="flex flex-col sm:flex-row gap-3 max-w-xl">
            <input type="text" name="track" value="{{ $trackRef }}" placeholder="Enter application reference"
                   class="flex-1 rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-mono uppercase">
            <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-6 py-2.5 text-sm transition">
                Check Status
            </button>
        </form>

        @if($trackRef !== '')
            <div class="mt-5 rounded-xl border p-4 {{ !empty($trackThrottled) ? 'border-rose-200 bg-rose-50' : ($trackedApplication ? 'border-emerald-200 bg-emerald-50' : 'border-amber-200 bg-amber-50') }}">
                @if(!empty($trackThrottled))
                    <p class="text-sm text-rose-900">Too many application status lookups from your network. Please wait a minute and try again.</p>
                @elseif($trackedApplication)
                    <p class="text-xs font-semibold uppercase text-[#14532D]">{{ $trackedApplication->reference }} &bull; {{ $trackedApplication->category->name }}</p>
                    <p class="text-base font-bold text-[#0F172A] mt-1">Current Stage: {{ $trackedApplication->status->label() }}</p>
                    <p class="text-sm text-slate-700 mt-1">{{ $trackedApplication->status->nextActionForApplicant() }}</p>
                @else
                    <p class="text-sm text-amber-900">No application found matching reference <strong>{{ $trackRef }}</strong>.</p>
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
