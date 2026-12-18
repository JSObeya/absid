<?php

namespace App\Services\Analytics;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\EventRegistration;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\MembershipCategory;
use App\Models\Payment;
use App\Models\WelfareCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardAnalyticsService
{
    public function getExecutiveSummary(?Carbon $from = null, ?Carbon $to = null, ?int $categoryId = null): array
    {
        $memberQuery = Member::query()->where('is_demo', false);
        $appQuery = Application::query()->where('is_demo', false);
        $paymentQuery = Payment::query()->where('status', PaymentStatus::Verified->value);

        if ($from) {
            $memberQuery->where('registered_at', '>=', $from);
            $appQuery->where('created_at', '>=', $from);
            $paymentQuery->where('verified_at', '>=', $from);
        }
        if ($to) {
            $memberQuery->where('registered_at', '<=', $to);
            $appQuery->where('created_at', '<=', $to);
            $paymentQuery->where('verified_at', '<=', $to);
        }
        if ($categoryId) {
            $memberQuery->where('membership_category_id', $categoryId);
            $appQuery->where('membership_category_id', $categoryId);
            $paymentQuery->whereHas('invoice.application', fn ($q) => $q->where('membership_category_id', $categoryId));
        }

        $totalApplicants = (clone $appQuery)->distinct('user_id')->count('user_id');
        $totalMembers = (clone $memberQuery)->where('status', MembershipStatus::Active->value)->count();
        $totalApplications = (clone $appQuery)->count();
        $pendingApplications = (clone $appQuery)->whereNotIn('status', [
            ApplicationStatus::RegistrationCompleted->value,
            ApplicationStatus::Rejected->value,
            ApplicationStatus::Withdrawn->value,
        ])->count();

        $awaitingEndorsement = (clone $appQuery)->whereIn('status', [
            ApplicationStatus::AwaitingExecutiveEndorsements->value,
            ApplicationStatus::PartiallyEndorsed->value,
        ])->count();

        $awaitingApproval = (clone $appQuery)->whereIn('status', [
            ApplicationStatus::FullyEndorsed->value,
            ApplicationStatus::AwaitingExecutiveCouncilDecision->value,
            ApplicationStatus::AwaitingGeneralBodyConferral->value,
        ])->count();

        $approvedApps = (clone $appQuery)->whereIn('status', [
            ApplicationStatus::Approved->value,
            ApplicationStatus::AwaitingRegistrationFee->value,
            ApplicationStatus::RegistrationFeePaid->value,
            ApplicationStatus::RegistrationCompleted->value,
        ])->count();

        $rejectedApps = (clone $appQuery)->where('status', ApplicationStatus::Rejected->value)->count();

        $outstandingInvoicesCount = Invoice::whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::PendingVerification->value])->count();
        $outstandingRegFees = Invoice::where('invoice_type', InvoiceType::RegistrationFee->value)
            ->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::PendingVerification->value])
            ->count();

        $verifiedPaymentsCount = (clone $paymentQuery)->count();
        $verifiedRevenueKobo = (int) (clone $paymentQuery)->sum('amount_kobo');

        $revenueByType = Payment::query()
            ->join('invoices', 'invoices.id', '=', 'payments.invoice_id')
            ->where('payments.status', PaymentStatus::Verified->value)
            ->when($from, fn ($q) => $q->where('payments.verified_at', '>=', $from))
            ->when($to, fn ($q) => $q->where('payments.verified_at', '<=', $to))
            ->select('invoices.invoice_type', DB::raw('SUM(payments.amount_kobo) as total_kobo'), DB::raw('COUNT(*) as count'))
            ->groupBy('invoices.invoice_type')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->invoice_type => [
                'total_kobo' => (int) $row->total_kobo,
                'count' => (int) $row->count,
            ]])
            ->all();

        $categoryDistribution = MembershipCategory::withCount([
            'members' => fn ($q) => $q->where('status', MembershipStatus::Active->value)->where('is_demo', false),
        ])->orderBy('sort_order')->get()->map(fn ($cat) => [
            'name' => $cat->name,
            'code' => $cat->code,
            'count' => $cat->members_count,
        ])->all();

        $geoDistribution = Member::where('status', MembershipStatus::Active->value)
            ->where('is_demo', false)
            ->whereNotNull('state')
            ->where('state', '!=', '')
            ->select('state', DB::raw('COUNT(*) as total'))
            ->groupBy('state')
            ->orderByDesc('total')
            ->limit(10)
            ->get()
            ->map(fn ($r) => ['state' => $r->state, 'total' => (int) $r->total])
            ->all();

        return [
            'total_applicants' => $totalApplicants,
            'total_members' => $totalMembers,
            'total_applications' => $totalApplications,
            'pending_applications' => $pendingApplications,
            'awaiting_endorsement' => $awaitingEndorsement,
            'awaiting_approval' => $awaitingApproval,
            'approved_applications' => $approvedApps,
            'rejected_applications' => $rejectedApps,
            'outstanding_invoices_count' => $outstandingInvoicesCount,
            'outstanding_registration_fees' => $outstandingRegFees,
            'registration_revenue_kobo' => (int) ($revenueByType[InvoiceType::RegistrationFee->value]['total_kobo'] ?? 0),
            'verified_payments_count' => $verifiedPaymentsCount,
            'verified_revenue_kobo' => $verifiedRevenueKobo,
            'revenue_by_type' => $revenueByType,
            'category_distribution' => $categoryDistribution,
            'geo_distribution' => $geoDistribution,
            'training_registrations' => EventRegistration::whereIn('status', ['registered', 'attended'])->count(),
            'welfare_cases_total' => WelfareCase::count(),
            'welfare_cases_pending' => WelfareCase::whereIn('status', ['submitted', 'under_review'])->count(),
            'recent_activities' => AuditLog::with('actor')->latest('created_at')->limit(10)->get(),
        ];
    }

    public function getPublicVerifiedStats(): array
    {
        $activeMembers = Member::where('status', MembershipStatus::Active->value)->where('is_demo', false)->count();
        $proMembers = Member::where('status', MembershipStatus::Active->value)->where('is_demo', false)
            ->whereHas('category', fn ($q) => $q->where('code', 'PRO'))->count();

        return [
            'has_records' => $activeMembers > 0,
            'active_members' => $activeMembers,
            'professional_members' => $proMembers,
        ];
    }
}
