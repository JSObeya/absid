<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MembershipCategory;
use App\Services\Analytics\DashboardAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminDashboardController extends Controller
{
    public function __construct(private readonly DashboardAnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $from = $request->filled('from') ? Carbon::parse((string) $request->query('from'))->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse((string) $request->query('to'))->endOfDay() : null;
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;

        return view('admin.dashboard', [
            'stats' => $this->analytics->getExecutiveSummary($from, $to, $categoryId),
            'categories' => MembershipCategory::orderBy('sort_order')->get(),
            'canViewFinance' => $request->user()->can('finance.view'),
            'canViewWelfare' => $request->user()->can('welfare.view_cases'),
        ]);
    }

    public function exportMembersCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $from = $request->filled('from') ? Carbon::parse((string) $request->query('from'))->startOfDay() : null;
        $to = $request->filled('to') ? Carbon::parse((string) $request->query('to'))->endOfDay() : null;
        $categoryId = $request->filled('category_id') ? (int) $request->query('category_id') : null;
        $status = $request->filled('status') ? (string) $request->query('status') : null;
        $search = trim((string) $request->query('q', ''));

        $members = Member::with(['category', 'user'])
            ->when($from, fn ($q) => $q->where('registered_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('registered_at', '<=', $to))
            ->when($categoryId, fn ($q) => $q->where('membership_category_id', $categoryId))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($sq) => $sq
                ->where('registration_number', 'like', "%{$search}%")
                ->orWhere('display_name', 'like', "%{$search}%")))
            ->orderBy('registration_number')
            ->get();

        return response()->streamDownload(function () use ($members) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Registration Number', 'Display Name', 'Category', 'Type', 'State', 'LGA', 'Status', 'Registered At']);
            foreach ($members as $m) {
                fputcsv($out, [
                    $m->registration_number,
                    $m->display_name,
                    $m->category?->name,
                    $m->applicant_type,
                    $m->state,
                    $m->lga,
                    $m->status->label(),
                    $m->registered_at?->toIso8601String(),
                ]);
            }
            fclose($out);
        }, 'absid-members-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
