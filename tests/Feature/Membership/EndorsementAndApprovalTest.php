<?php

namespace Tests\Feature\Membership;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentProvider;
use App\Exceptions\WorkflowException;
use App\Models\Application;
use App\Models\ExecutiveAppointment;
use App\Models\MembershipCategory;
use App\Models\User;
use App\Services\Finance\PaymentService;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EndorsementAndApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(ProductionSeeder::class);
    }

    private function createSubmittedApplication(string $categoryCode = 'PRO'): array
    {
        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $secretary = User::factory()->create(['email_verified_at' => now()]);
        $secretary->assignRole('general_secretary');

        $workflow = app(ApplicationWorkflowService::class);
        $payments = app(PaymentService::class);

        if ($categoryCode === 'HON') {
            $app = $workflow->createHonoraryNomination($secretary, $applicant, [
                'citation' => 'Distinguished renewable energy pioneer in Benue State.',
                'service_justification' => 'Over two decades advancing clean solar energy access.',
            ]);
        } else {
            $cat = MembershipCategory::where('code', $categoryCode)->firstOrFail();
            $app = $workflow->startApplication($applicant, $cat, 'individual');
        }

        $inv = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();
        $init = $payments->initiateOnlinePayment($inv, $applicant, PaymentProvider::Paystack);
        $payments->verifyFromGatewayPayload($init['payment']->reference, [
            'status' => 'success',
            'amount_kobo' => $inv->amount_kobo,
            'currency' => 'NGN',
        ], PaymentProvider::Paystack);

        $app = $workflow->issueOfficialForm($app->fresh(), $secretary);
        $workflow->saveDraft($app, [
            'full_name' => $applicant->name,
            'phone' => '+2348011122233',
            'email' => $applicant->email,
            'state' => 'Benue',
            'address' => 'Makurdi',
        ], $applicant);
        $app = $workflow->submitApplication($app->fresh(), [
            'declaration_accepted' => true,
            'good_character_declared' => true,
            'rules_accepted' => true,
            'privacy_acknowledged' => true,
            'declaration_signed_name' => $applicant->name,
        ], $applicant);

        return [$app->fresh(), $applicant, $secretary];
    }

    private function makeActiveExecutive(string $title = 'Executive Council Member'): User
    {
        $exec = User::factory()->create(['email_verified_at' => now()]);
        $exec->assignRole('executive_council');
        ExecutiveAppointment::create([
            'user_id' => $exec->id,
            'title' => $title,
            'is_active' => true,
            'can_endorse' => true,
            'appointed_at' => now()->subMonth(),
        ]);

        return $exec;
    }

    public function test_two_distinct_endorsements_enforced_no_auto_approval_and_material_change_invalidates(): void
    {
        [$app, $applicant, $secretary] = $this->createSubmittedApplication('PRO');
        $workflow = app(ApplicationWorkflowService::class);

        // Correction request & resubmission
        $app = $workflow->screenApplication($app, $secretary, 'correction_required', 'Please clarify years of experience.', 'Internal reviewer note');
        $this->assertSame(ApplicationStatus::CorrectionRequired, $app->status);

        $app = $workflow->submitApplication($app, [
            'declaration_accepted' => true,
            'good_character_declared' => true,
            'rules_accepted' => true,
            'privacy_acknowledged' => true,
            'declaration_signed_name' => $applicant->name,
        ], $applicant);
        $this->assertSame(ApplicationStatus::Submitted, $app->status);

        // Clear preliminary screening
        $app = $workflow->screenApplication($app, $secretary, 'cleared');
        $this->assertSame(ApplicationStatus::AwaitingExecutiveEndorsements, $app->status);

        // User with role but WITHOUT active ExecutiveAppointment must be blocked
        $unappointed = User::factory()->create(['email_verified_at' => now()]);
        $unappointed->assignRole('executive_council');
        try {
            $workflow->endorseApplication($app, $unappointed, 'endorsed', 'electronic');
            $this->fail('Expected rejection for executive without active appointment.');
        } catch (WorkflowException $e) {
            $this->assertStringContainsString('active', strtolower($e->getMessage()));
        }

        // First distinct executive endorses -> PartiallyEndorsed
        $exec1 = $this->makeActiveExecutive('Vice President');
        $exec2 = $this->makeActiveExecutive('Financial Secretary');

        $workflow->endorseApplication($app, $exec1, 'endorsed', 'electronic', 'Verified practice');
        $app->refresh();
        $this->assertSame(ApplicationStatus::PartiallyEndorsed, $app->status);

        // Same executive CANNOT endorse twice
        try {
            $workflow->endorseApplication($app, $exec1, 'endorsed', 'electronic');
            $this->fail('Duplicate executive endorsement should be blocked.');
        } catch (WorkflowException $e) {
            $this->assertStringContainsString('already', strtolower($e->getMessage()));
        }

        // Council CANNOT approve with only 1 endorsement
        try {
            $workflow->recordCouncilDecision($app, $secretary, 'approved', 'EXCO-01', now()->toDateString());
            $this->fail('Council approval must be blocked with fewer than 2 endorsements.');
        } catch (WorkflowException $e) {
            $this->assertStringContainsString('two', strtolower($e->getMessage()));
        }

        // Second distinct executive endorses -> AwaitingExecutiveCouncilDecision (NOT Approved!)
        $workflow->endorseApplication($app, $exec2, 'endorsed', 'electronic', 'Concur');
        $app->refresh();
        $this->assertSame(ApplicationStatus::AwaitingExecutiveCouncilDecision, $app->status);
        $this->assertNotSame(ApplicationStatus::Approved, $app->status);
        $this->assertSame(2, $app->validEndorsementCount());

        // Material change after endorsements must invalidate them and return for fresh review
        $workflow->applyMaterialChange($app, ['business_name' => 'Altered Solar Ventures'], $applicant, 'Changed entity name');
        $app->refresh();
        $this->assertSame(0, $app->validEndorsementCount());
        $this->assertSame(ApplicationStatus::CorrectionRequired, $app->status);

        // Resubmit, re-screen, re-endorse by 2 distinct executives, then record council approval
        $app = $workflow->submitApplication($app, [
            'declaration_accepted' => true,
            'good_character_declared' => true,
            'rules_accepted' => true,
            'privacy_acknowledged' => true,
            'declaration_signed_name' => $applicant->name,
        ], $applicant);
        $app = $workflow->screenApplication($app, $secretary, 'cleared');
        $workflow->endorseApplication($app, $exec1, 'endorsed', 'electronic');
        $workflow->endorseApplication($app, $exec2, 'endorsed', 'electronic');
        $app->refresh();

        $workflow->recordCouncilDecision($app, $secretary, 'approved', 'EXCO-2026-04', now()->toDateString(), 'Unanimous approval');
        $app->refresh();
        $this->assertSame(ApplicationStatus::AwaitingRegistrationFee, $app->status);
        $this->assertTrue($app->invoices()->where('invoice_type', InvoiceType::RegistrationFee->value)->exists());
    }

    public function test_honorary_membership_requires_general_body_conferral_before_registration_fee(): void
    {
        [$app, $nominee, $secretary] = $this->createSubmittedApplication('HON');
        $workflow = app(ApplicationWorkflowService::class);

        $app = $workflow->screenApplication($app, $secretary, 'cleared');
        $workflow->endorseApplication($app, $this->makeActiveExecutive('Exec A'), 'endorsed', 'electronic');
        $workflow->endorseApplication($app, $this->makeActiveExecutive('Exec B'), 'endorsed', 'electronic');
        $app->refresh();

        // Council approval of Honorary nomination must pause at AwaitingGeneralBodyConferral
        $workflow->recordCouncilDecision($app, $secretary, 'approved', 'EXCO-HON-01', now()->toDateString());
        $app->refresh();
        $this->assertSame(ApplicationStatus::AwaitingGeneralBodyConferral, $app->status);
        $this->assertFalse($app->invoices()->where('invoice_type', InvoiceType::RegistrationFee->value)->exists());

        // General Body Conferral unlocks registration fee
        $workflow->recordHonoraryConferral($app, $secretary, 'conferred', 'AGM-2026-RES-09', now()->toDateString(), 'Conferred by AGM');
        $app->refresh();
        $this->assertSame(ApplicationStatus::AwaitingRegistrationFee, $app->status);
        $this->assertTrue($app->invoices()->where('invoice_type', InvoiceType::RegistrationFee->value)->exists());
    }
}
