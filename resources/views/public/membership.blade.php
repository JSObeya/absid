@extends('layouts.public')
@section('title', $cmsPage?->meta_title ?: 'Membership Categories, Fees & Tracking — ABSID')
@section('meta_description', $cmsPage?->meta_description ?: ($cmsPage?->excerpt ?: 'Official ABSID membership categories, fees, eligibility criteria, and registration procedure.'))

@section('content')
<div class="bg-[#0F172A] text-white py-14">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-[#FACC15]">Membership &amp; Registration</span>
            <h1 class="text-3xl sm:text-4xl font-extrabold mt-2">{{ $cmsPage?->title ?: 'Membership Categories, Eligibility & Registration Procedure' }}</h1>
            <p class="text-slate-300 mt-2 max-w-2xl text-sm sm:text-base">
                {{ $cmsPage?->excerpt ?: 'Membership shall be open to individuals and business entities actively engaged in, professionally connected with, or demonstrably interested in solar and renewable-energy products and services in Nigeria, subject to the requirements of the ABSID Constitution.' }}
            </p>
        </div>
        <div class="shrink-0 flex flex-wrap gap-3">
            <a href="{{ route('membership.apply') }}" class="inline-flex items-center gap-2 rounded-xl bg-[#16A34A] hover:bg-emerald-500 px-6 py-3.5 text-sm font-bold text-white transition">
                Fill Application Online
            </a>
            <a href="{{ route('membership.form.download') }}" class="inline-flex items-center gap-2 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 px-5 py-3.5 text-sm font-semibold text-white transition">
                <i data-lucide="file-down" class="w-4 h-4 text-[#FACC15]"></i>
                Download Official Form (PDF)
            </a>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">
    {{-- Editable Official Eligibility & Admission Procedure (Authoritative ABSID Document) --}}
    @if($cmsPage && trim(strip_tags($cmsPage->body)) !== '')
        <div class="bg-white rounded-2xl border border-slate-200 p-7 sm:p-8 shadow-xs prose-absid">
            {!! $cmsPage->sanitizedBody() !!}
        </div>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-2xl border border-slate-200 p-7 shadow-xs">
                <h2 class="text-xl font-bold text-[#0F172A] mb-4">Eligibility</h2>
                <ol class="space-y-3 text-sm text-slate-700 leading-relaxed list-decimal pl-5">
                    <li>Membership shall be open to individuals and business entities actively engaged in, professionally connected with, or demonstrably interested in solar and renewable-energy products and services in Nigeria, subject to the requirements of this Constitution.</li>
                    <li>An applicant seeking Professional Membership shall demonstrate relevant engagement in the solar or renewable-energy sector and provide such evidence of business, professional practice, training or sector involvement as the Association may reasonably require. Associate and Honorary Membership shall be subject to the requirements applicable to their respective categories.</li>
                    <li>An applicant must be of good character and shall be subject to the admission and disciplinary provisions of this Constitution.</li>
                </ol>
            </div>
            <div class="bg-white rounded-2xl border border-slate-200 p-7 shadow-xs">
                <h2 class="text-xl font-bold text-[#0F172A] mb-3">Membership Categories</h2>
                <p class="text-sm text-slate-600 mb-3">Membership of the Association shall consist of the following three categories:</p>
                <ol class="space-y-2.5 text-sm text-slate-700 leading-relaxed list-decimal pl-5 mb-5">
                    <li><strong>Professional Members:</strong> Persons actively engaged in the solar energy industry with recognized competence, including Solar Engineers, Dealers, Installers, Technicians, and Consultants.</li>
                    <li><strong>Associate Members:</strong> Individuals, institutions, students, researchers, investors, manufacturers, and suppliers relevant to the sector who do not qualify as Professional Members.</li>
                    <li><strong>Honorary Members:</strong> Distinguished individuals who have rendered exceptional service to the solar sector or the Association, conferred by the General Body.</li>
                </ol>
                <h3 class="text-lg font-bold text-[#0F172A] mb-3">Admission and Registration Procedure</h3>
                <ol class="space-y-3 text-sm text-slate-700 leading-relaxed list-decimal pl-5">
                    <li><strong>Application Form:</strong> An intending member shall obtain an official Application Form from the General Secretary upon payment of a non-refundable application fee specified for their category (Professional Member: ₦2,000.00; Associate Member: ₦3,000.00; Honorary Member: ₦5,000.00).</li>
                    <li><strong>Endorsement:</strong> The completed application form must be duly endorsed and signed by any two (2) members of the executive council, and reviewed upon submission by the executive council for approval.</li>
                    <li><strong>Registration Fee:</strong> Upon approval, the applicant shall pay a one-time Registration Fee of Ten Thousand Naira (₦10,000.00) for all membership categories.</li>
                </ol>
                <p class="mt-4 pt-3 border-t border-slate-100 text-sm text-slate-700">
                    <strong>Documentation:</strong> Every fully registered member shall be issued an official Registration Number, Certificate of Membership, and Identification Card.
                </p>
            </div>
        </div>
    @endif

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

    {{-- Official Bank Transfer Payment Option (shown when configured by admin) --}}
    @if(!empty($bankDetails['bank_name']) && !empty($bankDetails['account_number']))
        <div class="bg-white rounded-2xl border border-emerald-200 p-7 shadow-xs">
            <span class="text-xs font-bold uppercase tracking-wider text-[#16A34A]">Payment Options</span>
            <h2 class="text-xl font-bold text-[#0F172A] mt-1">Pay Online (Paystack) or Direct Bank Transfer</h2>
            <p class="text-sm text-slate-600 mt-1">
                Applicants may settle application and post-approval registration invoices online via Paystack or via direct bank transfer into the official ABSID account below, then upload payment proof in their portal for verification.
            </p>
            <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4 rounded-xl bg-emerald-50/70 border border-emerald-200 p-4 text-sm">
                <div>
                    <dt class="text-xs text-slate-500">Bank Name</dt>
                    <dd class="font-bold text-[#0F172A] mt-0.5">{{ $bankDetails['bank_name'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Account Name</dt>
                    <dd class="font-bold text-[#0F172A] mt-0.5">{{ $bankDetails['account_name'] }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-slate-500">Account Number</dt>
                    <dd class="font-mono font-extrabold text-[#14532D] text-base mt-0.5">{{ $bankDetails['account_number'] }}</dd>
                </div>
            </dl>
            @if(!empty($bankDetails['instructions']))
                <p class="text-xs text-slate-600 mt-3 whitespace-pre-line">{{ $bankDetails['instructions'] }}</p>
            @endif
        </div>
    @endif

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
