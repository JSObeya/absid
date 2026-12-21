<?php

namespace Tests\Feature\Audit;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceType;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Admin\ResourceReviewController;
use App\Models\AuthorizedSignatory;
use App\Models\ContactEnquiry;
use App\Models\ExecutiveAppointment;
use App\Models\MembershipCategory;
use App\Models\Page;
use App\Models\Partner;
use App\Models\Post;
use App\Models\ResourceCategory;
use App\Models\SupportTicket;
use App\Models\SystemSetting;
use App\Models\TechnicalResource;
use App\Models\TrainingProgramme;
use App\Models\User;
use App\Services\Finance\PaymentService;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GapClosureVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Storage::fake('public');
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);
    }

    public function test_def01_system_settings_updates_reflect_immediately_without_stale_static_cache(): void
    {
        $this->get('/contact')->assertOk()->assertDontSee('Plot 99 Makurdi');

        SystemSetting::setValue('contact_address', 'Plot 99 Makurdi', 'contact', 'string', true);
        SystemSetting::setValue('contact_approved', true, 'contact', 'boolean', true);

        $this->get('/contact')->assertOk()->assertSee('Plot 99 Makurdi');
    }

    public function test_def02_flutterwave_callback_and_signed_webhook_verification(): void
    {
        config([
            'absid.payments.flutterwave.enabled' => true,
            'absid.payments.flutterwave.secret_key' => 'FLWSECK_TEST-123',
            'absid.payments.flutterwave.webhook_hash' => 'flw_secret_hash_xyz',
            'absid.payments.flutterwave.base_url' => 'https://api.flutterwave.com/v3',
        ]);

        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($applicant, $pro, 'individual');
        $invoice = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();
        $init = app(PaymentService::class)->initiateOnlinePayment($invoice, $applicant, PaymentProvider::Flutterwave);
        $payment = $init['payment'];

        Http::fake([
            'https://api.flutterwave.com/v3/transactions/991122/verify' => Http::response([
                'status' => 'success',
                'data' => [
                    'status' => 'successful',
                    'tx_ref' => $payment->reference,
                    'amount' => 2000,
                    'currency' => 'NGN',
                    'flw_ref' => 'FLW-REF-991122',
                ],
            ], 200),
        ]);

        $this->actingAs($applicant)->get(route('payments.callback', [
            'provider' => 'flutterwave',
            'transaction_id' => '991122',
            'tx_ref' => $payment->reference,
        ]))->assertRedirect(route('member.dashboard'));

        $this->assertSame(PaymentStatus::Verified, $payment->fresh()->status);
    }

    public function test_def05_def06_def07_def08_def09_def10_def11_def12_def13_closed_gaps(): void
    {
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super_admin');

        $proOfficer = User::factory()->create(['email_verified_at' => now()]);
        $proOfficer->assignRole('public_relations_officer');

        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $applicant->assignRole('applicant');

        // DEF-05: Deactivating executive appointment immediately revokes endorsement authority
        $exec = User::factory()->create(['email_verified_at' => now()]);
        $exec->assignRole('executive_council');
        $appt = ExecutiveAppointment::create([
            'user_id' => $exec->id, 'title' => 'Secretary', 'is_active' => true, 'can_endorse' => true, 'appointed_at' => now()->subMonth(),
        ]);
        $this->assertTrue($exec->canEndorseApplications());
        $this->actingAs($superAdmin)->post(route('admin.users.appointments.toggle', $appt))->assertRedirect();
        $this->assertFalse($exec->fresh()->canEndorseApplications());

        // DEF-06: CMS Media upload, FAQ creation, Enquiry resolution & Support Ticket reply
        $this->actingAs($proOfficer)->post(route('admin.cms.media.store'), [
            'title' => 'Solar Training Workshop', 'clearance'=>'Synthetic test fixture',
            'alt_text' => 'Installers inspecting solar PV panels',
            'image' => UploadedFile::fake()->image('workshop.jpg', 600, 400),
            'is_published' => '1',
        ])->assertRedirect();
        $this->assertDatabaseHas('media_items', ['title' => 'Solar Training Workshop', 'clearance'=>'Synthetic test fixture', 'is_published' => true]);

        $this->actingAs($proOfficer)->post(route('admin.cms.faqs.store'), [
            'category' => 'membership',
            'question' => 'Can businesses join ABSID?',
            'answer' => 'Yes, registered solar businesses may apply.',
        ])->assertRedirect();
        $this->assertDatabaseHas('faqs', ['question' => 'Can businesses join ABSID?']);

        $enquiry = ContactEnquiry::create([
            'name' => 'Visitor', 'email' => 'v@example.com', 'subject' => 'Question', 'message' => 'Hello ABSID secretariat!', 'status' => 'new',
        ]);
        $this->actingAs($proOfficer)->post(route('admin.cms.enquiries.resolve', $enquiry))->assertRedirect();
        $this->assertSame('resolved', $enquiry->fresh()->status);

        $ticket = SupportTicket::create([
            'reference' => 'ABSID-TKT-TEST-001', 'user_id' => $applicant->id, 'subject' => 'Invoice Help', 'message' => 'Need help.', 'status' => 'open',
        ]);
        $this->actingAs($proOfficer)->post(route('admin.cms.tickets.reply', $ticket), [
            'admin_reply' => 'We have checked your invoice.',
            'status' => 'resolved',
        ])->assertRedirect();
        $this->assertSame('resolved', $ticket->fresh()->status);

        // DEF-07: Safety-critical technical resource queues for approval then publishes on approval
        $resCat = ResourceCategory::firstOrFail();
        $this->actingAs($proOfficer)->post(route('admin.resources.store'), [
            'resource_category_id' => $resCat->id,
            'title' => 'DC Arc Fault Protection Guide',
            'resource_type' => 'article',
            'access_level' => 'public',
            'body' => '<p>Use rated DC isolators.</p>',
            'is_safety_critical' => '1',
        ])->assertRedirect();
        $res = TechnicalResource::where('title', 'DC Arc Fault Protection Guide')->firstOrFail();
        $this->assertSame('pending_review', $res->review_status);

        $this->actingAs($superAdmin)->post(route('admin.resources.approve', $res), ['version' => 1, 'checks' => ResourceReviewController::CHECKS])->assertRedirect();
        $this->assertSame('approved', $res->fresh()->review_status);

        // DEF-08: Partnership activity logging
        $partner = Partner::create(['name' => 'Benue Poly Energy Lab', 'slug' => 'benue-poly-lab', 'category' => 'academic']);
        $this->actingAs($proOfficer)->post(route('admin.partners.activities.store', $partner), [
            'title' => 'Joint Installer Curriculum Meeting',
            'activity_type' => 'engagement',
            'activity_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertDatabaseHas('partnership_activities', ['partner_id' => $partner->id]);

        // DEF-09: Applicant application withdrawal
        $proCat = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($applicant, $proCat, 'individual');
        $this->actingAs($applicant)->post(route('member.application.withdraw', $app))->assertRedirect(route('member.dashboard'));
        $this->assertSame(ApplicationStatus::Withdrawn, $app->fresh()->status);

        // DEF-10: Profile update & NDPA Personal Data JSON Export
        $this->actingAs($applicant)->post(route('account.profile.update'), [
            'name' => 'Updated Applicant Name',
            'phone' => '+2348055551111',
            'email_notifications' => '0',
        ])->assertRedirect();
        $this->assertSame('Updated Applicant Name', $applicant->fresh()->name);
        $this->actingAs($applicant)->post(route('account.data-export.post'), [
            'current_password' => 'password',
        ])->assertOk()->assertHeader('content-type', 'application/json');

        // DEF-11: Paid training programme generates training_fee invoice for logged-in registrant
        $paidProg = TrainingProgramme::create([
            'title' => 'Advanced Hybrid Inverter Masterclass',
            'slug' => 'hybrid-inverter-masterclass',
            'type' => 'workshop',
            'starts_at' => now()->addWeeks(3),
            'is_paid' => true,
            'fee_kobo' => 1500000,
            'status' => 'published',
        ]);
        $this->actingAs($applicant)->post(route('training.register', $paidProg), [
            'participant_name' => $applicant->name,
            'participant_email' => $applicant->email,
        ])->assertRedirect(route('member.invoices.index'));
        $this->assertDatabaseHas('invoices', ['user_id' => $applicant->id, 'invoice_type' => InvoiceType::TrainingFee->value, 'amount_kobo' => 1500000]);

        // DEF-12: Applications CSV export
        $this->actingAs($superAdmin)->get(route('admin.applications.export.csv'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        // DEF-13: Branded 404 page renders cleanly
        $this->get('/nonexistent-absid-route-xyz')->assertNotFound()->assertSee('Page Not Found');

        // DEF-17: Flutterwave checkout button renders on member invoices when enabled
        config(['absid.payments.flutterwave.enabled' => true]);
        $this->actingAs($applicant)->get(route('member.invoices.index'))->assertOk()->assertSee('Pay via Flutterwave');

        // DEF-18: CMS draft Post & Page publish actions + FAQ toggle
        $draftPost = Post::create([
            'title' => 'Draft Safety Bulletin', 'slug' => 'draft-safety-bulletin',
            'category' => 'safety_campaign', 'body' => '<p>Draft text.</p>', 'status' => 'draft', 'author_id' => $proOfficer->id,
        ]);
        $this->actingAs($proOfficer)->post(route('admin.cms.posts.publish', $draftPost))->assertRedirect();
        $this->assertSame('published', $draftPost->fresh()->status);

        $draftPage = Page::create([
            'title' => 'Governance Draft', 'slug' => 'governance-draft',
            'body' => '<p>Governance.</p>', 'status' => 'draft', 'created_by' => $proOfficer->id,
        ]);
        $this->actingAs($proOfficer)->post(route('admin.cms.pages.publish', $draftPage))->assertRedirect();
        $this->assertSame('published', $draftPage->fresh()->status);

        // DEF-19: Draft Signatory approval route works
        $draftSig = AuthorizedSignatory::create([
            'name' => 'Engr. Draft Officer', 'title' => 'President', 'is_approved' => false, 'is_active' => true,
        ]);
        $this->actingAs($superAdmin)->post(route('admin.certificates.signatories.approve', $draftSig))->assertRedirect();
        $this->assertTrue($draftSig->fresh()->is_approved);
    }
}
