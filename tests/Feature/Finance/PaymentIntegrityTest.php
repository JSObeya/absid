<?php

namespace Tests\Feature\Finance;

use App\Enums\InvoiceType;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\MembershipCategory;
use App\Models\Payment;
use App\Models\User;
use App\Services\Finance\InvoiceService;
use App\Services\Finance\PaymentService;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use LogicException;
use Tests\TestCase;

class PaymentIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(ProductionSeeder::class);
    }

    public function test_registration_fee_cannot_be_created_before_application_approval(): void
    {
        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();

        $app = app(ApplicationWorkflowService::class)->startApplication($applicant, $pro, 'individual');

        $this->expectException(WorkflowException::class);
        app(InvoiceService::class)->createRegistrationFeeInvoice($app);
    }

    public function test_amount_and_currency_validation_webhook_signature_and_idempotency(): void
    {
        config(['absid.payments.paystack.webhook_secret' => 'test_webhook_secret_key']);

        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $ass = MembershipCategory::where('code', 'ASS')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($applicant, $ass, 'individual');
        $invoice = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();

        $payments = app(PaymentService::class);
        $init = $payments->initiateOnlinePayment($invoice, $applicant, PaymentProvider::Paystack);
        $payment = $init['payment'];

        // Amount mismatch rejected
        try {
            $payments->verifyFromGatewayPayload($payment->reference, [
                'status' => 'success',
                'amount_kobo' => 100000, // Wrong amount (expected 300000)
                'currency' => 'NGN',
            ], PaymentProvider::Paystack);
            $this->fail('Amount mismatch should throw WorkflowException.');
        } catch (WorkflowException $e) {
            $this->assertStringContainsString('mismatch', strtolower($e->getMessage()));
        }

        // Currency mismatch rejected
        try {
            $payments->verifyFromGatewayPayload($payment->reference, [
                'status' => 'success',
                'amount_kobo' => 300000,
                'currency' => 'USD',
            ], PaymentProvider::Paystack);
            $this->fail('Currency mismatch should throw WorkflowException.');
        } catch (WorkflowException $e) {
            $this->assertStringContainsString('currency', strtolower($e->getMessage()));
        }

        // Invalid Paystack webhook signature rejected (400)
        $payload = json_encode([
            'event' => 'charge.success',
            'data' => [
                'id' => 987654321,
                'reference' => $payment->reference,
                'status' => 'success',
                'amount' => 300000,
                'currency' => 'NGN',
            ],
        ]);

        $this->postJson('/webhooks/paystack', json_decode($payload, true), [
            'X-Paystack-Signature' => 'bad_signature',
        ])->assertStatus(400);

        // Valid signed webhook succeeds
        $validSig = hash_hmac('sha512', $payload, 'test_webhook_secret_key');
        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $validSig,
        ], $payload)->assertOk();

        $this->assertSame(PaymentStatus::Verified, $payment->fresh()->status);
        $this->assertDatabaseCount('payment_receipts', 1);

        // Replaying the exact same webhook is idempotent (no duplicate receipts)
        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $validSig,
        ], $payload)->assertOk()->assertJson(['status' => 'duplicate_ignored']);

        $this->assertDatabaseCount('payment_receipts', 1);

        // Verified payment amounts are immutable (cannot silently edit)
        $verified = Payment::findOrFail($payment->id);
        try {
            $verified->amount_kobo = 50000;
            $verified->save();
            $this->fail('Silently editing verified payment amount should throw LogicException.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('adjustment', strtolower($e->getMessage()));
        }

        // Authorized Finance Officer records auditable adjustment instead
        $finance = User::factory()->create(['email_verified_at' => now()]);
        $finance->assignRole('finance_officer');
        $adj = $payments->createAdjustment($verified->fresh(), $finance, 'correction', -50000, 'Reconciled bank charge discrepancy');
        $this->assertDatabaseHas('financial_adjustments', ['id' => $adj->id, 'amount_kobo' => -50000]);
    }
}
