<?php

namespace Tests\Feature\Security;

use App\Models\MembershipCategory;
use App\Models\User;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RoleMatrixAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->seed(ProductionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'is_active' => true]);
        $user->assignRole($role);

        return $user;
    }

    public function test_all_twelve_roles_have_strictly_enforced_server_side_access_boundaries(): void
    {
        // 1. Super Admin
        $superAdmin = $this->userWithRole('super_admin');
        $this->actingAs($superAdmin)->get('/admin')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/users')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/settings')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/audit-logs')->assertOk();

        // 2. President
        $president = $this->userWithRole('president');
        $this->actingAs($president)->get('/admin')->assertOk();
        $this->actingAs($president)->get('/admin/applications')->assertOk();
        $this->actingAs($president)->get('/admin/finance')->assertOk();
        $this->actingAs($president)->get('/admin/users')->assertForbidden();

        // 3. General Secretary
        $genSec = $this->userWithRole('general_secretary');
        $this->actingAs($genSec)->get('/admin/applications')->assertOk();
        $this->actingAs($genSec)->get('/admin/cms')->assertOk();
        $this->actingAs($genSec)->get('/admin/settings')->assertOk();
        $this->actingAs($genSec)->get('/admin/users')->assertForbidden();

        // 4. Executive Council Member
        $exec = $this->userWithRole('executive_council');
        $this->actingAs($exec)->get('/admin/applications')->assertOk();
        $this->actingAs($exec)->get('/admin/honorary')->assertOk();
        $this->actingAs($exec)->get('/admin/finance')->assertForbidden();
        $this->actingAs($exec)->get('/admin/welfare')->assertForbidden();
        $this->actingAs($exec)->get('/admin/settings')->assertForbidden();

        // 5. Membership Officer
        $memOff = $this->userWithRole('membership_officer');
        $this->actingAs($memOff)->get('/admin/applications')->assertOk();
        $this->actingAs($memOff)->get('/admin/members')->assertOk();
        $this->actingAs($memOff)->get('/admin/directory')->assertOk();
        $this->actingAs($memOff)->get('/admin/finance')->assertForbidden();

        // 6. Finance Officer
        $finOff = $this->userWithRole('finance_officer');
        $this->actingAs($finOff)->get('/admin/finance')->assertOk();
        $this->actingAs($finOff)->get('/admin/welfare')->assertOk();
        $this->actingAs($finOff)->get('/admin/cms')->assertForbidden();
        $this->actingAs($finOff)->get('/admin/users')->assertForbidden();

        // 7. Training Officer
        $trnOff = $this->userWithRole('training_officer');
        $this->actingAs($trnOff)->get('/admin/training')->assertOk();
        $this->actingAs($trnOff)->get('/admin/resources')->assertOk();
        $this->actingAs($trnOff)->get('/admin/finance')->assertForbidden();

        // 8. Welfare Officer
        $wlfOff = $this->userWithRole('welfare_officer');
        $this->actingAs($wlfOff)->get('/admin/welfare')->assertOk();
        $this->actingAs($wlfOff)->get('/admin/finance')->assertForbidden();
        $this->actingAs($wlfOff)->get('/admin/cms')->assertForbidden();

        // 9. Public Relations Officer
        $proOff = $this->userWithRole('public_relations_officer');
        $this->actingAs($proOff)->get('/admin/cms')->assertOk();
        $this->actingAs($proOff)->get('/admin/partners')->assertOk();
        $this->actingAs($proOff)->get('/admin/directory')->assertOk();
        $this->actingAs($proOff)->get('/admin/finance')->assertForbidden();
        $this->actingAs($proOff)->get('/admin/welfare')->assertForbidden();

        // 10. Auditor (Read-only oversight; cannot mutate fees, roles, or settings)
        $auditor = $this->userWithRole('auditor');
        $this->actingAs($auditor)->get('/admin')->assertOk();
        $this->actingAs($auditor)->get('/admin/finance')->assertOk();
        $this->actingAs($auditor)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($auditor)->get('/admin/settings')->assertForbidden();
        $this->actingAs($auditor)->get('/admin/users')->assertForbidden();

        // 11. Registered Member (without admin role -> cannot enter /admin)
        $member = $this->userWithRole('member');
        $this->actingAs($member)->get('/member/dashboard')->assertOk();
        $this->actingAs($member)->get('/admin')->assertForbidden();

        // 12. Applicant (cannot access /admin, cannot self-approve, endorse, change fees, or elevate roles)
        $applicant = $this->userWithRole('applicant');
        $proCat = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($applicant, $proCat, 'individual');

        $this->actingAs($applicant)->get('/admin')->assertForbidden();
        $this->actingAs($applicant)->post(route('admin.applications.issue-form', $app))->assertForbidden();
        $this->actingAs($applicant)->post(route('admin.applications.endorse', $app), ['decision' => 'endorsed', 'endorsement_method' => 'electronic'])->assertForbidden();
        $this->actingAs($applicant)->post(route('admin.applications.council-decision', $app), ['decision' => 'approved', 'meeting_reference' => 'FAKE', 'meeting_date' => now()->toDateString()])->assertForbidden();
        $this->actingAs($applicant)->post(route('admin.finance.fee-schedules.update', $proCat), ['application_fee_ngn' => 0, 'registration_fee_ngn' => 0, 'effective_from' => now()->toDateString(), 'approval_reference' => 'HACK'])->assertForbidden();
        $this->actingAs($applicant)->post(route('admin.users.roles.sync', $applicant), ['roles' => ['super_admin']])->assertForbidden();
        // Applicant cannot access active-member-only pages
        $this->actingAs($applicant)->get('/member/documents')->assertRedirect(route('member.dashboard'));
        $this->actingAs($applicant)->get('/member/directory')->assertRedirect(route('member.dashboard'));
        $this->actingAs($applicant)->get('/member/welfare')->assertRedirect(route('member.dashboard'));
    }
}
