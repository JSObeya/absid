<?php

namespace Tests\Feature\Membership;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentProvider;
use App\Exceptions\WorkflowException;
use App\Models\MembershipCategory;
use App\Models\User;
use App\Services\Finance\PaymentService;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);
    }

    public function test_official_fees_match_authoritative_schedule_and_honorary_self_apply_is_blocked(): void
    {
        $pro = MembershipCategory::with('activeFeeSchedule')->where('code', 'PRO')->firstOrFail();
        $ass = MembershipCategory::with('activeFeeSchedule')->where('code', 'ASS')->firstOrFail();
        $hon = MembershipCategory::with('activeFeeSchedule')->where('code', 'HON')->firstOrFail();

        $this->assertSame(200000, $pro->activeFeeSchedule->application_fee_kobo);
        $this->assertSame(1000000, $pro->activeFeeSchedule->registration_fee_kobo);

        $this->assertSame(300000, $ass->activeFeeSchedule->application_fee_kobo);
        $this->assertSame(1000000, $ass->activeFeeSchedule->registration_fee_kobo);

        $this->assertSame(500000, $hon->activeFeeSchedule->application_fee_kobo);
        $this->assertSame(1000000, $hon->activeFeeSchedule->registration_fee_kobo);
        $this->assertFalse($hon->allows_self_application);

        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $workflow = app(ApplicationWorkflowService::class);

        $this->expectException(WorkflowException::class);
        $workflow->startApplication($applicant, $hon, 'individual');
    }

    public function test_form_issuance_blocked_before_fee_verification_then_draft_upload_and_submission_work(): void
    {
        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $secretary = User::factory()->create(['email_verified_at' => now()]);
        $secretary->assignRole('general_secretary');

        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $workflow = app(ApplicationWorkflowService::class);
        $payments = app(PaymentService::class);

        $app = $workflow->startApplication($applicant, $pro, 'individual');
        $this->assertSame(ApplicationStatus::AwaitingApplicationFee, $app->status);

        $invoice = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();
        $this->assertSame(200000, $invoice->amount_kobo);

        // Must NOT allow issuing official form before application fee is verified
        try {
            $workflow->issueOfficialForm($app, $secretary);
            $this->fail('Expected WorkflowException when issuing form before fee payment.');
        } catch (WorkflowException $e) {
            $this->assertStringContainsString('verified', strtolower($e->getMessage()));
        }

        // Verify payment via sandbox server payload
        $init = $payments->initiateOnlinePayment($invoice, $applicant, PaymentProvider::Paystack);
        $payments->verifyFromGatewayPayload($init['payment']->reference, [
            'status' => 'success',
            'amount_kobo' => 200000,
            'currency' => 'NGN',
            'provider_reference' => 'PS-TEST-001',
        ], PaymentProvider::Paystack);

        $app->refresh();
        $this->assertSame(ApplicationStatus::AwaitingOfficialForm, $app->status);

        // Issue official form
        $app = $workflow->issueOfficialForm($app, $secretary);
        $this->assertSame(ApplicationStatus::Draft, $app->status);
        $this->assertNotNull($app->form_issued_at);

        // Save draft via HTTP endpoint
        $this->actingAs($applicant)->post(route('member.application.draft', $app), [
            'applicant_type' => 'individual',
            'full_name' => 'Terna Ocholi',
            'phone' => '+2348099998888',
            'email' => $applicant->email,
            'state' => 'Benue',
            'lga' => 'Makurdi',
            'address' => 'Makurdi, Benue State',
            'occupation' => 'Solar Installer',
            'specialization_summary' => 'Residential & Hybrid PV',
        ])->assertRedirect();

        // Reject malicious PHP upload
        $badFile = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($applicant)->post(route('member.application.documents.upload', $app), [
            'document_type' => 'training_certificate',
            'document' => $badFile,
        ])->assertSessionHasErrors('document');

        // Accept valid PDF upload stored on private disk
        $pdfFile = UploadedFile::fake()->create('solar-cert.pdf', 120, 'application/pdf');
        $this->actingAs($applicant)->post(route('member.application.documents.upload', $app), [
            'document_type' => 'training_certificate',
            'document' => $pdfFile,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('application_documents', 1);
        $doc = $app->documents()->firstOrFail();
        $this->assertSame('private', $doc->storage_disk);
        Storage::disk('private')->assertExists($doc->storage_path);

        // Submit application with required declarations
        $this->actingAs($applicant)->post(route('member.application.submit', $app), [
            'declaration_accepted' => '1',
            'good_character_declared' => '1',
            'rules_accepted' => '1',
            'privacy_acknowledged' => '1',
            'declaration_signed_name' => 'Terna Ocholi',
        ])->assertRedirect(route('member.dashboard'));

        $this->assertSame(ApplicationStatus::Submitted, $app->fresh()->status);
    }
}
