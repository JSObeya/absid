<?php

namespace App\Services\Finance;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\FinancialAdjustment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\PaymentWebhookEvent;
use App\Models\User;
use App\Notifications\PortalEventNotification;
use App\Services\Membership\RegistrationCompletionService;
use App\Services\Security\AuditLogService;
use App\Services\Workflow\ApplicationWorkflowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        private readonly AuditLogService $audit,
        private readonly ApplicationWorkflowService $workflowService,
        private readonly RegistrationCompletionService $registrationService
    ) {}

    /**
     * @return array{payment: Payment, authorization_url: string, sandbox: bool}
     */
    public function initiateOnlinePayment(Invoice $invoice, User $payer, ?PaymentProvider $provider = null): array
    {
        $this->assertInvoicePayable($invoice, $payer);

        $provider ??= PaymentProvider::tryFrom((string) config('absid.payments.default_provider', 'paystack'))
            ?? PaymentProvider::Paystack;

        $reference = 'ABSID-PAY-'.now()->format('YmdHis').'-'.strtoupper(Str::random(6));

        $payment = Payment::create([
            'reference' => $reference,
            'invoice_id' => $invoice->id,
            'user_id' => $payer->id,
            'provider' => $provider,
            'amount_kobo' => $invoice->amount_kobo,
            'currency' => $invoice->currency,
            'status' => PaymentStatus::Initiated,
        ]);

        $this->audit->log('payment.initiated', $payment, null, [
            'invoice_number' => $invoice->invoice_number,
            'amount_kobo' => $invoice->amount_kobo,
            'provider' => $provider->value,
        ], $payer);

        $sandboxMode = (bool) config('absid.payments.sandbox_mode', true);
        $paystackSecret = (string) config('absid.payments.paystack.secret_key');
        $flwSecret = (string) config('absid.payments.flutterwave.secret_key');

        // Live / real test-key Paystack initialization when non-placeholder secret key is supplied
        if ($provider === PaymentProvider::Paystack && ! $sandboxMode && $paystackSecret !== '' && ! str_contains($paystackSecret, 'placeholder')) {
            $response = Http::withToken($paystackSecret)
                ->timeout(15)
                ->post(rtrim((string) config('absid.payments.paystack.base_url'), '/').'/transaction/initialize', [
                    'email' => $payer->email,
                    'amount' => $invoice->amount_kobo,
                    'currency' => $invoice->currency,
                    'reference' => $payment->reference,
                    'callback_url' => route('payments.callback', ['provider' => 'paystack']),
                    'metadata' => [
                        'invoice_id' => $invoice->id,
                        'invoice_number' => $invoice->invoice_number,
                        'invoice_type' => $invoice->invoice_type->value,
                    ],
                ]);

            if (! $response->successful() || ! data_get($response->json(), 'status')) {
                $payment->update(['status' => PaymentStatus::Failed, 'gateway_response' => $response->json()]);
                throw new WorkflowException('Unable to initialize Paystack checkout. Please try again or use bank transfer.');
            }

            return [
                'payment' => $payment,
                'authorization_url' => (string) data_get($response->json(), 'data.authorization_url'),
                'sandbox' => false,
            ];
        }

        // Live / real test-key Flutterwave initialization when enabled and configured
        if ($provider === PaymentProvider::Flutterwave && ! $sandboxMode && $flwSecret !== '' && ! str_contains($flwSecret, 'placeholder')) {
            $response = Http::withToken($flwSecret)
                ->timeout(15)
                ->post(rtrim((string) config('absid.payments.flutterwave.base_url'), '/').'/payments', [
                    'tx_ref' => $payment->reference,
                    'amount' => $invoice->amount_kobo / 100,
                    'currency' => $invoice->currency,
                    'redirect_url' => route('payments.callback', ['provider' => 'flutterwave']),
                    'customer' => [
                        'email' => $payer->email,
                        'name' => $payer->name,
                    ],
                    'customizations' => [
                        'title' => 'ABSID Membership Portal',
                        'description' => $invoice->description,
                    ],
                ]);

            if (! $response->successful() || data_get($response->json(), 'status') !== 'success') {
                $payment->update(['status' => PaymentStatus::Failed, 'gateway_response' => $response->json()]);
                throw new WorkflowException('Unable to initialize Flutterwave checkout. Please try again or use bank transfer.');
            }

            return [
                'payment' => $payment,
                'authorization_url' => (string) data_get($response->json(), 'data.link'),
                'sandbox' => false,
            ];
        }

        // Sandbox checkout flow for local/staging/testing without initiating real financial charges
        return [
            'payment' => $payment,
            'authorization_url' => route('payments.sandbox.checkout', ['reference' => $payment->reference]),
            'sandbox' => true,
        ];
    }

    public function submitManualBankTransfer(Invoice $invoice, User $payer, string $evidencePath, ?string $notes = null): Payment
    {
        $this->assertInvoicePayable($invoice, $payer);

        return DB::transaction(function () use ($invoice, $payer, $evidencePath, $notes) {
            $inv = Invoice::lockForUpdate()->findOrFail($invoice->id);
            if ($inv->status === InvoiceStatus::Paid) {
                throw new WorkflowException('This invoice has already been paid.');
            }

            $payment = Payment::create([
                'reference' => 'ABSID-MAN-'.now()->format('YmdHis').'-'.strtoupper(Str::random(5)),
                'invoice_id' => $inv->id,
                'user_id' => $payer->id,
                'provider' => PaymentProvider::BankTransfer,
                'amount_kobo' => $inv->amount_kobo,
                'currency' => $inv->currency,
                'status' => PaymentStatus::PendingReview,
                'evidence_path' => $evidencePath,
                'evidence_notes' => $notes,
            ]);

            $inv->status = InvoiceStatus::PendingVerification;
            $inv->save();

            $this->audit->log('payment.manual_evidence_submitted', $payment, null, [
                'invoice_number' => $inv->invoice_number,
                'amount_kobo' => $inv->amount_kobo,
            ], $payer);

            return $payment;
        });
    }

    public function verifyFromGatewayPayload(
        string $reference,
        array $gatewayData,
        PaymentProvider $provider,
        ?User $actor = null
    ): Payment {
        return DB::transaction(function () use ($reference, $gatewayData, $provider, $actor) {
            $payment = Payment::lockForUpdate()->where('reference', $reference)->first();
            if (! $payment) {
                throw new WorkflowException("Payment reference [{$reference}] was not found.");
            }

            // Idempotency: already verified payments return safely without creating duplicates
            if ($payment->status === PaymentStatus::Verified) {
                return $payment->fresh(['invoice', 'receipt']);
            }

            $invoice = Invoice::lockForUpdate()->with('application')->findOrFail($payment->invoice_id);
            if ($invoice->status === InvoiceStatus::Paid) {
                return $payment->fresh(['invoice', 'receipt']);
            }

            // Re-validate registration fee eligibility server-side before accepting payment
            if ($invoice->invoice_type === InvoiceType::RegistrationFee && $invoice->application) {
                if (! in_array($invoice->application->status, [
                    ApplicationStatus::Approved,
                    ApplicationStatus::AwaitingRegistrationFee,
                    ApplicationStatus::RegistrationFeePaid,
                ], true)) {
                    throw new WorkflowException('Registration fee cannot be verified for an unapproved application.');
                }
            }

            $gatewayStatus = strtolower((string) ($gatewayData['status'] ?? ''));
            $gatewayAmountKobo = (int) ($gatewayData['amount_kobo'] ?? 0);
            $gatewayCurrency = strtoupper((string) ($gatewayData['currency'] ?? ''));

            if (! in_array($gatewayStatus, ['success', 'successful'], true)) {
                $payment->update([
                    'status' => PaymentStatus::Failed,
                    'gateway_response' => $gatewayData,
                ]);
                throw new WorkflowException('Payment gateway did not report a successful transaction.');
            }

            if ($gatewayAmountKobo !== $invoice->amount_kobo) {
                $payment->update([
                    'status' => PaymentStatus::Failed,
                    'gateway_response' => $gatewayData,
                ]);
                $this->audit->log('payment.amount_mismatch', $payment, null, [
                    'expected_kobo' => $invoice->amount_kobo,
                    'received_kobo' => $gatewayAmountKobo,
                ], $actor);
                throw new WorkflowException('Payment amount mismatch detected. Expected '.$invoice->amount_kobo.' kobo, received '.$gatewayAmountKobo.' kobo.');
            }

            if ($gatewayCurrency !== strtoupper($invoice->currency)) {
                $payment->update([
                    'status' => PaymentStatus::Failed,
                    'gateway_response' => $gatewayData,
                ]);
                throw new WorkflowException("Payment currency mismatch detected. Expected {$invoice->currency}, received {$gatewayCurrency}.");
            }

            return $this->finalizeVerifiedPayment($payment, $invoice, $actor, $gatewayData['provider_reference'] ?? $reference, $gatewayData);
        });
    }

    public function handlePaystackWebhook(string $rawPayload, ?string $signature): array
    {
        $secret = (string) (config('absid.payments.paystack.webhook_secret') ?: config('absid.payments.paystack.secret_key'));
        $computed = hash_hmac('sha512', $rawPayload, $secret);
        $valid = $signature !== null && $secret !== '' && hash_equals($computed, $signature);

        $decoded = json_decode($rawPayload, true) ?? [];
        $eventType = (string) ($decoded['event'] ?? 'unknown');
        $reference = (string) data_get($decoded, 'data.reference', '');
        $eventId = (string) (data_get($decoded, 'data.id') ?: hash('sha256', $rawPayload));

        if (! $valid) {
            PaymentWebhookEvent::firstOrCreate(
                ['provider' => 'paystack', 'event_id' => 'invalid-'.hash('sha256', $rawPayload.microtime())],
                [
                    'event_type' => $eventType,
                    'reference' => $reference,
                    'signature_valid' => false,
                    'payload' => $decoded,
                    'processing_status' => 'rejected_invalid_signature',
                ]
            );
            throw new WorkflowException('Invalid Paystack webhook signature.');
        }

        // Deduplicate repeated webhook deliveries
        $existing = PaymentWebhookEvent::where('provider', 'paystack')->where('event_id', $eventId)->first();
        if ($existing && $existing->processing_status === 'processed') {
            return ['status' => 'duplicate_ignored', 'event_id' => $eventId];
        }

        $webhookEvent = $existing ?? PaymentWebhookEvent::create([
            'provider' => 'paystack',
            'event_id' => $eventId,
            'event_type' => $eventType,
            'reference' => $reference,
            'signature_valid' => true,
            'payload' => $decoded,
            'processing_status' => 'received',
        ]);

        if ($eventType === 'charge.success' && $reference !== '') {
            $this->verifyFromGatewayPayload($reference, [
                'status' => data_get($decoded, 'data.status', 'success'),
                'amount_kobo' => (int) data_get($decoded, 'data.amount', 0),
                'currency' => (string) data_get($decoded, 'data.currency', 'NGN'),
                'provider_reference' => (string) data_get($decoded, 'data.id', $reference),
                'raw' => $decoded,
            ], PaymentProvider::Paystack);
        }

        $webhookEvent->update([
            'processing_status' => 'processed',
            'processed_at' => now(),
        ]);

        return ['status' => 'processed', 'event_id' => $eventId];
    }

    public function handleFlutterwaveWebhook(string $rawPayload, ?string $verifHash): array
    {
        $expectedHash = (string) config('absid.payments.flutterwave.webhook_hash');
        $valid = $verifHash !== null && $expectedHash !== '' && hash_equals($expectedHash, $verifHash);
        $decoded = json_decode($rawPayload, true) ?? [];
        $reference = (string) data_get($decoded, 'data.tx_ref', '');
        $eventId = (string) (data_get($decoded, 'data.id') ?: hash('sha256', $rawPayload));

        if (! $valid) {
            throw new WorkflowException('Invalid Flutterwave webhook signature.');
        }

        $existing = PaymentWebhookEvent::where('provider', 'flutterwave')->where('event_id', $eventId)->first();
        if ($existing && $existing->processing_status === 'processed') {
            return ['status' => 'duplicate_ignored', 'event_id' => $eventId];
        }

        $webhookEvent = $existing ?? PaymentWebhookEvent::create([
            'provider' => 'flutterwave',
            'event_id' => $eventId,
            'event_type' => (string) ($decoded['event'] ?? 'charge.completed'),
            'reference' => $reference,
            'signature_valid' => true,
            'payload' => $decoded,
            'processing_status' => 'received',
        ]);

        if (strtolower((string) data_get($decoded, 'data.status')) === 'successful' && $reference !== '') {
            // Flutterwave reports major units (NGN), convert cleanly to kobo
            $amountNgn = (float) data_get($decoded, 'data.amount', 0);
            $this->verifyFromGatewayPayload($reference, [
                'status' => 'successful',
                'amount_kobo' => (int) round($amountNgn * 100),
                'currency' => (string) data_get($decoded, 'data.currency', 'NGN'),
                'provider_reference' => (string) data_get($decoded, 'data.flw_ref', $reference),
                'raw' => $decoded,
            ], PaymentProvider::Flutterwave);
        }

        $webhookEvent->update(['processing_status' => 'processed', 'processed_at' => now()]);

        return ['status' => 'processed', 'event_id' => $eventId];
    }

    public function approveManualPayment(Payment $payment, User $financeOfficer): Payment
    {
        if (! $financeOfficer->can('finance.verify_manual_payment') || $financeOfficer->id === $payment->user_id) {
            throw new WorkflowException('You are not authorized to verify this manual payment.');
        }

        return DB::transaction(function () use ($payment, $financeOfficer) {
            $lockedPayment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($lockedPayment->status === PaymentStatus::Verified) {
                return $lockedPayment->fresh(['invoice', 'receipt']);
            }
            if ($lockedPayment->status !== PaymentStatus::PendingReview) {
                throw new WorkflowException('Only pending manual payments can be manually verified.');
            }

            $invoice = Invoice::lockForUpdate()->with('application')->findOrFail($lockedPayment->invoice_id);

            return $this->finalizeVerifiedPayment($lockedPayment, $invoice, $financeOfficer, 'MANUAL-VERIFIED');
        });
    }

    public function rejectManualPayment(Payment $payment, User $financeOfficer, string $reason): Payment
    {
        if (! $financeOfficer->can('finance.verify_manual_payment')) {
            throw new WorkflowException('You are not authorized to reject manual payments.');
        }

        return DB::transaction(function () use ($payment, $financeOfficer, $reason) {
            $lockedPayment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($lockedPayment->status !== PaymentStatus::PendingReview) {
                throw new WorkflowException('Only pending manual payments can be rejected.');
            }

            $lockedPayment->update([
                'status' => PaymentStatus::Failed,
                'rejection_reason' => $reason,
                'verified_by' => $financeOfficer->id,
                'verified_at' => now(),
            ]);

            $invoice = Invoice::lockForUpdate()->findOrFail($lockedPayment->invoice_id);
            if ($invoice->status === InvoiceStatus::PendingVerification) {
                $invoice->update(['status' => InvoiceStatus::Unpaid]);
            }

            $this->audit->log('payment.manual_rejected', $lockedPayment, null, [
                'reason' => $reason,
                'rejected_by' => $financeOfficer->id,
            ], $financeOfficer);

            $lockedPayment->user?->notify(new PortalEventNotification(
                'Bank Transfer Verification Declined',
                "Your submitted bank transfer proof for invoice {$invoice->invoice_number} could not be verified. Reason: {$reason}",
                'View Invoices',
                url('/member/invoices'),
                'payment'
            ));

            return $lockedPayment->fresh();
        });
    }

    public function createAdjustment(Payment $payment, User $financeOfficer, string $type, int $amountKobo, string $reason): FinancialAdjustment
    {
        if (! $financeOfficer->can('finance.create_adjustment')) {
            throw new WorkflowException('You are not authorized to create financial adjustments.');
        }

        return DB::transaction(function () use ($payment, $financeOfficer, $type, $amountKobo, $reason) {
            $adjustment = FinancialAdjustment::create([
                'payment_id' => $payment->id,
                'invoice_id' => $payment->invoice_id,
                'adjustment_type' => $type,
                'amount_kobo' => $amountKobo,
                'reason' => $reason,
                'reference' => 'ABSID-ADJ-'.now()->format('YmdHis').'-'.strtoupper(Str::random(4)),
                'approved_by' => $financeOfficer->id,
            ]);

            $this->audit->log('finance.adjustment_created', $adjustment, null, [
                'payment_id' => $payment->id,
                'adjustment_type' => $type,
                'amount_kobo' => $amountKobo,
                'reason' => $reason,
            ], $financeOfficer);

            return $adjustment;
        });
    }

    private function finalizeVerifiedPayment(
        Payment $payment,
        Invoice $invoice,
        ?User $actor,
        ?string $providerReference = null,
        ?array $gatewayResponse = null
    ): Payment {
        $payment->status = PaymentStatus::Verified;
        $payment->paid_at = now();
        $payment->verified_at = now();
        $payment->verified_by = $actor?->id;
        if ($providerReference) {
            $payment->provider_reference = $providerReference;
        }
        if ($gatewayResponse) {
            $payment->gateway_response = $gatewayResponse;
        }
        $payment->save();

        $invoice->status = InvoiceStatus::Paid;
        $invoice->paid_at = now();
        $invoice->save();

        $receipt = PaymentReceipt::firstOrCreate(
            ['payment_id' => $payment->id],
            [
                'receipt_number' => 'ABSID-RCT-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'invoice_id' => $invoice->id,
                'issued_at' => now(),
                'metadata' => [
                    'payer_name' => $payment->user?->name,
                    'invoice_number' => $invoice->invoice_number,
                    'description' => $invoice->description,
                    'amount_kobo' => $payment->amount_kobo,
                    'currency' => $payment->currency,
                    'provider' => $payment->provider->label(),
                ],
            ]
        );

        $this->audit->log('payment.verified', $payment, null, [
            'invoice_number' => $invoice->invoice_number,
            'receipt_number' => $receipt->receipt_number,
            'amount_kobo' => $payment->amount_kobo,
            'provider' => $payment->provider->value,
        ], $actor);

        // Trigger downstream membership workflow safely
        if ($invoice->application_id) {
            $application = $invoice->application()->first();
            if ($application) {
                if ($invoice->invoice_type === InvoiceType::ApplicationFee) {
                    $this->workflowService->markApplicationFeePaid($application, $actor);
                } elseif ($invoice->invoice_type === InvoiceType::RegistrationFee) {
                    $this->registrationService->completeRegistration($application, $actor);
                }
            }
        }

        return $payment->fresh(['invoice', 'receipt']);
    }

    private function assertInvoicePayable(Invoice $invoice, User $payer): void
    {
        if ($invoice->user_id !== $payer->id) {
            throw new WorkflowException('You can only pay your own invoices.');
        }

        if ($invoice->status === InvoiceStatus::Paid) {
            throw new WorkflowException('This invoice has already been paid.');
        }

        if ($invoice->status === InvoiceStatus::Cancelled) {
            throw new WorkflowException('This invoice has been cancelled.');
        }

        // Strict guard: never allow initiating registration fee payment before application approval
        if ($invoice->invoice_type === InvoiceType::RegistrationFee) {
            $application = $invoice->application()->with(['category', 'honoraryConferral'])->first();
            if (! $application || ! in_array($application->status, [
                ApplicationStatus::Approved,
                ApplicationStatus::AwaitingRegistrationFee,
            ], true)) {
                throw new WorkflowException('Registration fee payment cannot be initiated before formal approval.');
            }
            if ($application->category->requires_general_body_conferral && $application->honoraryConferral?->decision !== 'conferred') {
                throw new WorkflowException('Honorary Membership registration fee requires recorded General Body conferral.');
            }
        }
    }
}
