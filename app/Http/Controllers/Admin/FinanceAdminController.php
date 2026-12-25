<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Http\Controllers\Controller;
use App\Models\FinancialAdjustment;
use App\Models\MembershipCategory;
use App\Models\MembershipFeeSchedule;
use App\Models\Payment;
use App\Models\SystemSetting;
use App\Services\Finance\PaymentService;
use App\Services\Security\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FinanceAdminController extends Controller
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly AuditLogService $audit
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('finance.view'), 403);

        $payments = Payment::with(['invoice.application.category', 'user', 'verifier', 'receipt'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('provider'), fn ($q, $p) => $q->where('provider', $p))
            ->when($request->query('type'), fn ($q, $t) => $q->whereHas('invoice', fn ($iq) => $iq->where('invoice_type', $t)))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.finance.index', [
            'payments' => $payments,
            'pendingManualCount' => Payment::where('status', PaymentStatus::PendingReview->value)->count(),
            'totalVerifiedKobo' => (int) Payment::where('status', PaymentStatus::Verified->value)->sum('amount_kobo'),
            'categories' => MembershipCategory::with('activeFeeSchedule')->orderBy('sort_order')->get(),
            'adjustments' => FinancialAdjustment::with(['payment', 'approver'])->latest('created_at')->limit(10)->get(),
            'bankDetails' => [
                'bank_name' => (string) SystemSetting::getValue('bank_name', ''),
                'account_name' => (string) SystemSetting::getValue('bank_account_name', ''),
                'account_number' => (string) SystemSetting::getValue('bank_account_number', ''),
                'instructions' => (string) SystemSetting::getValue('bank_instructions', ''),
            ],
        ]);
    }

    public function updateBankDetails(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canAny(['settings.manage', 'finance.manage_fee_schedules']), 403);

        $validated = $request->validate([
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_name' => ['nullable', 'string', 'max:180'],
            'bank_account_number' => ['nullable', 'string', 'max:40'],
            'bank_instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach (['bank_name', 'bank_account_name', 'bank_account_number', 'bank_instructions'] as $key) {
            SystemSetting::setValue($key, trim((string) ($validated[$key] ?? '')), 'governance', 'string', true, $request->user()->id);
        }

        $this->audit->log('finance.bank_details_updated', null, null, [
            'bank_name' => trim((string) ($validated['bank_name'] ?? '')),
            'has_account_number' => trim((string) ($validated['bank_account_number'] ?? '')) !== '',
        ], $request->user());

        return back()->with('success', 'Official Manual Bank Transfer details updated and published for applicants.');
    }

    public function approveManual(Request $request, Payment $payment): RedirectResponse
    {
        try {
            $this->paymentService->approveManualPayment($payment, $request->user());
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Payment {$payment->reference} verified and receipt issued.");
    }

    public function rejectManual(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);

        try {
            $this->paymentService->rejectManualPayment($payment, $request->user(), $validated['reason']);
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Manual payment {$payment->reference} rejected.");
    }

    public function createAdjustment(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'adjustment_type' => ['required', 'in:reversal,correction,waiver'],
            'amount_ngn' => ['required', 'numeric'],
            'reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $this->paymentService->createAdjustment(
                $payment,
                $request->user(),
                $validated['adjustment_type'],
                (int) round(((float) $validated['amount_ngn']) * 100),
                $validated['reason']
            );
        } catch (WorkflowException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Auditable financial adjustment entry recorded.');
    }

    public function updateFeeSchedule(Request $request, MembershipCategory $category): RedirectResponse
    {
        abort_unless($request->user()->can('finance.manage_fee_schedules'), 403);

        $validated = $request->validate([
            'application_fee_ngn' => ['required', 'numeric', 'min:0'],
            'registration_fee_ngn' => ['required', 'numeric', 'min:0'],
            'effective_from' => ['required', 'date'],
            'approval_reference' => ['required', 'string', 'max:120'],
        ]);

        DB::transaction(function () use ($category, $validated, $request) {
            $category->feeSchedules()->where('is_active', true)->update([
                'is_active' => false,
                'effective_to' => now(),
            ]);

            $schedule = MembershipFeeSchedule::create([
                'membership_category_id' => $category->id,
                'application_fee_kobo' => (int) round(((float) $validated['application_fee_ngn']) * 100),
                'registration_fee_kobo' => (int) round(((float) $validated['registration_fee_ngn']) * 100),
                'currency' => 'NGN',
                'effective_from' => $validated['effective_from'],
                'approved_by' => $request->user()->id,
                'approval_reference' => $validated['approval_reference'],
                'is_active' => true,
            ]);

            $this->audit->log('finance.fee_schedule_updated', $schedule, null, [
                'category' => $category->code,
                'application_fee_kobo' => $schedule->application_fee_kobo,
                'registration_fee_kobo' => $schedule->registration_fee_kobo,
                'approval_reference' => $schedule->approval_reference,
            ], $request->user());
        });

        return back()->with('success', "New fee schedule activated for {$category->name}. Existing invoices retain their historical schedule.");
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('finance.view'), 403);

        $payments = Payment::with(['invoice.application.category', 'user', 'receipt'])
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('provider'), fn ($q, $p) => $q->where('provider', $p))
            ->when($request->query('type'), fn ($q, $t) => $q->whereHas('invoice', fn ($iq) => $iq->where('invoice_type', $t)))
            ->when($request->query('category_id'), fn ($q, $c) => $q->whereHas('invoice.application', fn ($aq) => $aq->where('membership_category_id', (int) $c)))
            ->when($request->query('from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->query('to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($payments) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Payment Reference', 'Invoice Number', 'Type', 'Category', 'Payer', 'Provider', 'Amount (NGN)', 'Currency', 'Status', 'Receipt Number', 'Verified At']);
            foreach ($payments as $p) {
                fputcsv($out, [
                    $p->reference,
                    $p->invoice?->invoice_number,
                    $p->invoice?->invoice_type?->label(),
                    $p->invoice?->application?->category?->name,
                    $p->user?->name,
                    $p->provider->label(),
                    number_format($p->amount_kobo / 100, 2, '.', ''),
                    $p->currency,
                    $p->status->label(),
                    $p->receipt?->receipt_number,
                    $p->verified_at?->toIso8601String(),
                ]);
            }
            fclose($out);
        }, 'absid-financial-report-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
