@extends('layouts.dashboard')
@section('title', 'Executive Dashboard — ABSID Administration')
@section('page_title', 'Executive Analytics Dashboard')

@section('content')
<div class="space-y-6">
    {{-- Filters & Exports --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-4 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('admin.dashboard') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">From Date</label>
                <input type="date" name="from" value="{{ request('from') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">To Date</label>
                <input type="date" name="to" value="{{ request('to') }}" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-500 mb-1">Category</label>
                <select name="category_id" class="rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 px-3 py-1.5 text-xs">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((int) request('category_id') === $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-[#14532D] text-white px-4 py-1.5 text-xs font-semibold">Apply</button>
        </form>
        <div class="flex flex-wrap gap-2">
            @can('applications.view_all')
                <a href="{{ route('admin.applications.export.csv', request()->query()) }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                    Export Applications CSV
                </a>
            @endcan
            <a href="{{ route('admin.reports.members.csv', request()->query()) }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                Export Members CSV
            </a>
            @if($canViewFinance)
                <a href="{{ route('admin.finance.export.csv', request()->query()) }}" class="rounded-xl border border-slate-300 dark:border-slate-700 px-3.5 py-1.5 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-800">
                    Export Finance CSV
                </a>
            @endif
        </div>
    </div>

    {{-- KPI Stat Cards (100% Real DB Records) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs font-medium text-slate-500">Active Registered Members</p>
            <p class="text-3xl font-extrabold text-[#14532D] dark:text-emerald-400 mt-1">{{ number_format($stats['total_members']) }}</p>
            <p class="text-[11px] text-slate-500 mt-1">{{ number_format($stats['total_applicants']) }} total applicants</p>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs font-medium text-slate-500">Pending Applications</p>
            <p class="text-3xl font-extrabold mt-1">{{ number_format($stats['pending_applications']) }}</p>
            <p class="text-[11px] text-slate-500 mt-1">{{ $stats['awaiting_endorsement'] }} endorsement &bull; {{ $stats['awaiting_approval'] }} council &bull; {{ $stats['approved_applications'] }}/{{ $stats['rejected_applications'] }} appr/rej</p>
        </div>
        @if($canViewFinance)
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
                <p class="text-xs font-medium text-slate-500">Verified Revenue (NGN)</p>
                <p class="text-2xl font-extrabold text-[#16A34A] mt-1">₦{{ number_format($stats['verified_revenue_kobo'] / 100, 0) }}</p>
                <p class="text-[11px] text-slate-500 mt-1">Reg rev: ₦{{ number_format($stats['registration_revenue_kobo'] / 100, 0) }} &bull; {{ $stats['outstanding_invoices_count'] }} unpaid inv</p>
            </div>
        @else
            <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
                <p class="text-xs font-medium text-slate-500">Approved / Rejected</p>
                <p class="text-2xl font-extrabold mt-1">{{ $stats['approved_applications'] }} / {{ $stats['rejected_applications'] }}</p>
            </div>
        @endif
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-5">
            <p class="text-xs font-medium text-slate-500">Training Registrations</p>
            <p class="text-3xl font-extrabold mt-1">{{ number_format($stats['training_registrations']) }}</p>
            @if($canViewWelfare)
                <p class="text-[11px] text-slate-500 mt-1">Welfare cases: {{ $stats['welfare_cases_total'] }} ({{ $stats['welfare_cases_pending'] }} pending)</p>
            @endif
        </div>
    </div>

    {{-- Interactive Charts --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="text-sm font-bold mb-4">Active Membership Distribution by Category</h2>
            <canvas id="categoryChart" height="180"></canvas>
        </div>
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
            <h2 class="text-sm font-bold mb-4">Geographical Distribution (Top States)</h2>
            <canvas id="geoChart" height="180"></canvas>
        </div>
    </div>

    {{-- Recent Audit Activity --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 p-6">
        <h2 class="text-sm font-bold mb-4">Recent Administrative &amp; Governance Activity</h2>
        <div class="divide-y divide-slate-200 dark:divide-slate-800 text-xs">
            @forelse($stats['recent_activities'] as $act)
                <div class="py-2.5 flex items-center justify-between gap-4">
                    <div>
                        <span class="font-mono font-semibold text-[#14532D] dark:text-emerald-400">{{ $act->event }}</span>
                        <span class="text-slate-500">by {{ $act->actor_name }}</span>
                    </div>
                    <span class="text-slate-400 shrink-0">{{ $act->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <p class="text-slate-500 py-3">No activity recorded yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (!window.Chart) return;
    const catData = @json($stats['category_distribution']);
    new window.Chart(document.getElementById('categoryChart'), {
        type: 'doughnut',
        data: {
            labels: catData.map(c => c.name),
            datasets: [{ data: catData.map(c => c.count), backgroundColor: ['#14532D', '#16A34A', '#FACC15'] }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    const geoData = @json($stats['geo_distribution']);
    new window.Chart(document.getElementById('geoChart'), {
        type: 'bar',
        data: {
            labels: geoData.length ? geoData.map(g => g.state) : ['No state records yet'],
            datasets: [{ label: 'Active Members', data: geoData.length ? geoData.map(g => g.total) : [0], backgroundColor: '#16A34A', borderRadius: 6 }]
        },
        options: { responsive: true, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
    });
});
</script>
@endpush
