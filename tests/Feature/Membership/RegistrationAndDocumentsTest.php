<?php

namespace Tests\Feature\Membership;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentProvider;
use App\Exceptions\WorkflowException;
use App\Models\AuthorizedSignatory;
use App\Models\DocumentTemplate;
use App\Models\ExecutiveAppointment;
use App\Models\Member;
use App\Models\MembershipCategory;
use App\Models\User;
use App\Services\Document\CertificateService;
use App\Services\Finance\PaymentService;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationAndDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(ProductionSeeder::class);
    }

    private function completeMemberRegistration(string $name, string $categoryCode = 'PRO'): Member
    {
        $applicant = User::factory()->create(['name' => $name, 'email_verified_at' => now()]);
        $secretary = User::factory()->create(['email_verified_at' => now()]);
        $secretary->assignRole('general_secretary');

        $exec1 = User::factory()->create(['email_verified_at' => now()]);
        $exec1->assignRole('executive_council');
        ExecutiveAppointment::create(['user_id' => $exec1->id, 'title' => 'VP', 'is_active' => true, 'can_endorse' => true, 'appointed_at' => now()->subMonth()]);

        $exec2 = User::factory()->create(['email_verified_at' => now()]);
        $exec2->assignRole('executive_council');
        ExecutiveAppointment::create(['user_id' => $exec2->id, 'title' => 'Treasurer', 'is_active' => true, 'can_endorse' => true, 'appointed_at' => now()->subMonth()]);

        $workflow = app(ApplicationWorkflowService::class);
        $payments = app(PaymentService::class);
        $cat = MembershipCategory::where('code', $categoryCode)->firstOrFail();

        $app = $workflow->startApplication($applicant, $cat, 'individual');
        $appInv = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();
        $init1 = $payments->initiateOnlinePayment($appInv, $applicant, PaymentProvider::Paystack);
        $payments->verifyFromGatewayPayload($init1['payment']->reference, ['status' => 'success', 'amount_kobo' => $appInv->amount_kobo, 'currency' => 'NGN'], PaymentProvider::Paystack);

        $app = $workflow->issueOfficialForm($app->fresh(), $secretary);
        $workflow->saveDraft($app, ['full_name' => $name, 'phone' => '+2348000000001', 'email' => $applicant->email, 'state' => 'Benue', 'address' => 'Makurdi'], $applicant);
        $app = $workflow->submitApplication($app->fresh(), [
            'declaration_accepted' => true, 'good_character_declared' => true,
            'rules_accepted' => true, 'privacy_acknowledged' => true, 'declaration_signed_name' => $name,
        ], $applicant);
        $app = $workflow->screenApplication($app, $secretary, 'cleared');
        $workflow->endorseApplication($app, $exec1, 'endorsed', 'electronic');
        $workflow->endorseApplication($app, $exec2, 'endorsed', 'electronic');
        $workflow->recordCouncilDecision($app->fresh(), $secretary, 'approved', 'EXCO-2026-10', now()->toDateString());

        $regInv = $app->fresh()->invoices()->where('invoice_type', InvoiceType::RegistrationFee->value)->firstOrFail();
        $init2 = $payments->initiateOnlinePayment($regInv, $applicant, PaymentProvider::Paystack);
        $payments->verifyFromGatewayPayload($init2['payment']->reference, ['status' => 'success', 'amount_kobo' => $regInv->amount_kobo, 'currency' => 'NGN'], PaymentProvider::Paystack);

        $this->assertSame(ApplicationStatus::RegistrationCompleted, $app->fresh()->status);

        return $app->fresh()->member()->firstOrFail();
    }

    public function test_sequential_unique_reg_numbers_certificate_gating_pdf_qr_verification_and_revocation(): void
    {
        $year = now()->format('Y');
        $member1 = $this->completeMemberRegistration('Engr. Iorlumun Tyough', 'PRO');
        $member2 = $this->completeMemberRegistration('Amina Suleiman Solar', 'PRO');

        $this->assertSame("ABSID/PRO/{$year}/000001", $member1->registration_number);
        $this->assertSame("ABSID/PRO/{$year}/000002", $member2->registration_number);

        $certService = app(CertificateService::class);

        // Certificate issuance MUST be blocked before templates & signatories are officially approved
        try {
            $certService->issueCertificate($member1);
            $this->fail('Unapproved templates must block certificate issuance.');
        } catch (WorkflowException $e) {
            $this->assertStringContainsString('approved', strtolower($e->getMessage()));
        }

        // Approve templates and signatory
        DocumentTemplate::query()->update(['is_approved' => true, 'approved_at' => now()]);
        AuthorizedSignatory::create([
            'name' => 'ABSID Authorized Officer',
            'title' => 'General Secretary',
            'is_approved' => true,
            'is_active' => true,
        ]);

        $cert = $certService->issueCertificate($member1);
        $card = $certService->issueIdCard($member1);

        $this->assertSame(64, strlen($cert->verification_token));
        $this->assertNotEmpty($certService->generateCertificatePdf($cert)->output());
        $this->assertNotEmpty($certService->generateIdCardPdf($card)->output());

        // Public verification works by token and reg number WITHOUT exposing PII (email/phone)
        $verifyRes = $this->get(route('verify.token', $cert->verification_token));
        $verifyRes->assertOk()
            ->assertSee('Engr. Iorlumun Tyough')
            ->assertSee($member1->registration_number)
            ->assertSee('Valid')
            ->assertDontSee($member1->user->email);

        // Revocation and versioned reissuance
        $sec = User::factory()->create(['email_verified_at' => now()]);
        $sec->assignRole('general_secretary');

        $certService->revokeCertificate($cert, $sec, 'Name correction reissue');
        $this->assertSame('revoked', $cert->fresh()->status);

        $reissued = $certService->issueCertificate($member1, $sec, true);
        $this->assertSame(2, $reissued->version);
        $this->assertNotSame($cert->verification_token, $reissued->verification_token);
    }
}
