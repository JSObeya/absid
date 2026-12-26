@extends('layouts.dashboard')
@section('title', 'Confidential Welfare Requests — ABSID')
@section('page_title', 'Welfare & Support Applications')

@section('content')
<div class="space-y-6">
    @if($welfareEnabled)
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="text-lg font-bold mb-1">Submit Confidential Welfare Request</h2>
            <p class="text-xs text-slate-500 mb-4">All welfare submissions are strictly confidential and reviewed only by authorized Welfare and Finance officers.</p>
            <form method="POST" action="{{ route('member.welfare.store') }}" enctype="multipart/form-data" class="space-y-4 max-w-2xl">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Assistance Category</label>
                        <select name="assistance_category" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                            <option value="medical_relief">Medical Relief</option>
                            <option value="bereavement">Bereavement Support</option>
                            <option value="emergency_relief">Emergency / Disaster Relief</option>
                            <option value="business_hardship">Business Hardship Support</option>
                            <option value="other">Other Approved Welfare Support</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Requested Amount (NGN, optional)</label>
                        <input type="number" name="requested_amount_ngn" min="0" step="100" class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Brief Summary</label>
                    <input type="text" name="summary" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Detailed Explanation</label>
                    <textarea name="details" rows="4" required class="w-full rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-2 text-sm"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Supporting Document (Optional, PDF/JPG/PNG)</label>
                    <input type="file" name="supporting_document" accept="image/*,application/pdf" class="text-sm">
                </div>
                <button type="submit" class="rounded-xl bg-[#14532D] hover:bg-[#16A34A] text-white font-semibold px-5 py-2.5 text-sm">
                    Submit Confidential Request
                </button>
            </form>
        </div>
    @else
        <div class="rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 p-6 text-sm text-amber-900 dark:text-amber-200">
            Welfare submissions are currently disabled until ABSID formally activates its approved welfare policy in System Settings.
        </div>
    @endif

    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h3 class="font-bold text-base mb-4">My Welfare Cases</h3>
        @forelse($cases as $case)
            <div class="py-3 border-b border-slate-100 dark:border-slate-800 last:border-0 flex items-center justify-between gap-3 text-sm">
                <div>
                    <p class="font-bold">{{ $case->summary }} <span class="font-mono text-xs text-slate-500">({{ $case->reference }})</span></p>
                    <p class="text-xs text-slate-500">{{ ucfirst(str_replace('_', ' ', $case->assistance_category)) }} &bull; Submitted {{ $case->created_at->format('d M Y') }}</p>
                </div>
                <span class="rounded-full bg-slate-100 dark:bg-slate-800 px-3 py-1 text-xs font-bold uppercase">{{ str_replace('_', ' ', $case->status) }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500">No welfare cases submitted.</p>
        @endforelse
    </div>
</div>
@endsection
