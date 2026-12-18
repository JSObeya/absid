<?php

namespace Tests\Feature\Security;

use App\Enums\MembershipStatus;
use App\Exceptions\WorkflowException;
use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\DirectoryListing;
use App\Models\Member;
use App\Models\MembershipCategory;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\Operations\WelfareService;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class SecurityAndAccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);
    }

    public function test_unauthorized_admin_access_and_private_document_idor_are_blocked(): void
    {
        $applicant1 = User::factory()->create(['email_verified_at' => now()]);
        $applicant1->assignRole('applicant');
        $applicant2 = User::factory()->create(['email_verified_at' => now()]);
        $applicant2->assignRole('applicant');

        // Applicant cannot access /admin
        $this->actingAs($applicant1)->get('/admin')->assertForbidden();

        // Create private application document for applicant1
        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($applicant1, $pro, 'individual');

        Storage::disk('private')->put('applications/test/secret.pdf', '%PDF-1.4 fake');
        $doc = ApplicationDocument::create([
            'application_id' => $app->id,
            'document_type' => 'cac_certificate',
            'original_filename' => 'secret.pdf',
            'storage_disk' => 'private',
            'storage_path' => 'applications/test/secret.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 13,
            'uploaded_by' => $applicant1->id,
        ]);

        // Applicant2 MUST be blocked (IDOR prevention)
        $this->actingAs($applicant2)->get(route('files.private.application-doc', $doc))->assertForbidden();

        // Owner CAN download
        $this->actingAs($applicant1)->get(route('files.private.application-doc', $doc))->assertOk();
    }

    public function test_directory_requires_consent_and_admin_approval(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($user, $pro, 'individual');

        $member = Member::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'membership_category_id' => $pro->id,
            'registration_number' => 'ABSID/PRO/2026/000099',
            'applicant_type' => 'business',
            'display_name' => 'Benue Clean Energy Ltd',
            'state' => 'Benue',
            'status' => MembershipStatus::Active,
        ]);

        $listing = DirectoryListing::create([
            'member_id' => $member->id,
            'consent_given' => true,
            'approval_status' => 'pending_approval',
            'business_name' => 'Benue Clean Energy Ltd',
            'state' => 'Benue',
        ]);

        // Not visible before admin approval
        $this->get('/directory')->assertOk()->assertDontSee('Benue Clean Energy Ltd');

        // Visible after approval
        $listing->update(['approval_status' => 'approved', 'approved_at' => now()]);
        $this->get('/directory')->assertOk()->assertSee('Benue Clean Energy Ltd');

        // Hidden immediately when member withdraws consent
        $listing->update(['consent_given' => false]);
        $this->get('/directory')->assertOk()->assertDontSee('Benue Clean Energy Ltd');
    }

    public function test_welfare_confidentiality_separation_of_duties_and_audit_log_immutability(): void
    {
        SystemSetting::setValue('welfare_enabled', true, 'governance', 'boolean', true);

        $memberUser = User::factory()->create(['email_verified_at' => now()]);
        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($memberUser, $pro, 'individual');
        $member = Member::create([
            'user_id' => $memberUser->id,
            'application_id' => $app->id,
            'membership_category_id' => $pro->id,
            'registration_number' => 'ABSID/PRO/2026/000088',
            'applicant_type' => 'individual',
            'display_name' => $memberUser->name,
            'status' => MembershipStatus::Active,
        ]);

        $welfareService = app(WelfareService::class);
        $case = $welfareService->submitCase($member, [
            'assistance_category' => 'medical_relief',
            'summary' => 'Confidential medical relief request',
            'details' => 'Confidential medical assistance details for registered member.',
            'requested_amount_ngn' => 50000,
        ]);

        // Public welfare info page must NEVER leak beneficiary details
        $this->get('/welfare')->assertOk()->assertDontSee($case->summary)->assertDontSee($member->display_name);

        // Welfare Officer approves
        $welfareOfficer = User::factory()->create(['email_verified_at' => now()]);
        $welfareOfficer->assignRole('welfare_officer');
        $welfareService->reviewCase($case, $welfareOfficer, 'approved', 5000000, 'Verified medical bill');

        // Welfare Officer CANNOT authorize disbursement (separation of duties)
        try {
            $welfareService->authorizeDisbursement($case->fresh(), $welfareOfficer, 'DISB-001');
            $this->fail('Welfare Officer should not be able to disburse.');
        } catch (WorkflowException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Separate Finance Officer CAN authorize disbursement
        $financeOfficer = User::factory()->create(['email_verified_at' => now()]);
        $financeOfficer->assignRole('finance_officer');
        $disbursed = $welfareService->authorizeDisbursement($case->fresh(), $financeOfficer, 'DISB-2026-001');
        $this->assertSame('disbursed', $disbursed->status);

        // Audit logs cannot be modified or deleted
        $log = AuditLog::firstOrFail();
        $this->expectException(LogicException::class);
        $log->delete();
    }
}
