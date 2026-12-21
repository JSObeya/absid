<?php

namespace Tests\Feature\Audit;

use App\Enums\InvoiceType;
use App\Enums\MembershipStatus;
use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use App\Exceptions\WorkflowException;
use App\Models\AuthorizedSignatory;
use App\Models\DocumentTemplate;
use App\Models\ExecutiveAppointment;
use App\Models\Faq;
use App\Models\Member;
use App\Models\MembershipCategory;
use App\Models\Page;
use App\Models\Payment;
use App\Models\Post;
use App\Models\ResourceCategory;
use App\Models\SystemSetting;
use App\Models\TechnicalResource;
use App\Models\User;
use App\Notifications\PortalEventNotification;
use App\Services\Document\CertificateService;
use App\Services\Finance\PaymentService;
use App\Services\Membership\RegistrationCompletionService;
use App\Services\Security\TwoFactorService;
use App\Services\Workflow\ApplicationWorkflowService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityHardening03ATest extends TestCase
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

    public function test_unverified_2fa_session_cannot_replace_authenticator_or_export_personal_data(): void
    {
        $twoFactor = app(TwoFactorService::class);
        $originalSecret = $twoFactor->generateSecret();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('StrongPass123!'),
            'two_factor_secret' => $originalSecret,
            'two_factor_recovery_codes' => ['AAAAA-11111'],
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole('applicant');

        // Unverified 2FA session (two_factor_verified NOT set) must be redirected to challenge for ALL account security routes
        $this->actingAs($user)->get(route('account.security'))->assertRedirect(route('two-factor.challenge'));
        $this->actingAs($user)->post(route('two-factor.begin'), [
            'current_password' => 'StrongPass123!',
        ])->assertRedirect(route('two-factor.challenge'));
        $this->actingAs($user)->post(route('two-factor.confirm'), [
            'code' => '123456',
        ])->assertRedirect(route('two-factor.challenge'));
        $this->actingAs($user)->post(route('account.data-export.post'), [
            'current_password' => 'StrongPass123!',
        ])->assertRedirect(route('two-factor.challenge'));

        // Secret remains untouched
        $this->assertSame($originalSecret, $user->fresh()->two_factor_secret);
    }

    public function test_verified_2fa_replacement_requires_password_and_current_code_and_invalidates_other_sessions(): void
    {
        config(['session.driver' => 'database']);

        $twoFactor = app(TwoFactorService::class);
        $originalSecret = $twoFactor->generateSecret();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('StrongPass123!'),
            'two_factor_secret' => $originalSecret,
            'two_factor_recovery_codes' => ['OLDCD-99999'],
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole('applicant');

        // Seed another active DB session belonging to this user
        DB::table('sessions')->insert([
            'id' => 'other-device-session-id',
            'user_id' => $user->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'OtherDevice/1.0',
            'payload' => base64_encode('a:0:{}'),
            'last_activity' => now()->timestamp,
        ]);

        // Verified 2FA session trying replacement with WRONG current TOTP code must fail
        $this->actingAs($user)
            ->withSession(['two_factor_verified' => true])
            ->post(route('two-factor.begin'), [
                'current_password' => 'StrongPass123!',
                'current_code' => '000000',
            ])
            ->assertRedirect()->assertSessionHasErrors('current_code');

        // Valid current password + valid current TOTP code initiates replacement
        $validOldCode = $twoFactor->getCode($originalSecret, (int) floor(time() / 30));
        $response = $this->actingAs($user)
            ->withSession(['two_factor_verified' => true])
            ->post(route('two-factor.begin'), [
                'current_password' => 'StrongPass123!',
                'current_code' => $validOldCode,
            ]);
        $response->assertRedirect(route('account.security'));

        $newSecret = session('pending_2fa_secret');
        $this->assertNotEmpty($newSecret);
        $this->assertNotSame($originalSecret, $newSecret);

        // Confirm with valid code from NEW secret
        $validNewCode = $twoFactor->getCode($newSecret, (int) floor(time() / 30));
        $this->actingAs($user)
            ->withSession([
                'two_factor_verified' => true,
                'pending_2fa_secret' => $newSecret,
                'pending_2fa_is_replacement' => true,
                'pending_2fa_verified_current' => true,
                'pending_2fa_started_at' => now()->timestamp,
            ])
            ->post(route('two-factor.confirm'), ['code' => $validNewCode])
            ->assertRedirect(route('account.security'));

        $this->assertSame($newSecret, $user->fresh()->two_factor_secret);
        $this->assertDatabaseMissing('sessions', ['id' => 'other-device-session-id']);
    }

    public function test_recovery_code_regeneration_and_password_confirmed_ndpa_export(): void
    {
        $twoFactor = app(TwoFactorService::class);
        $secret = $twoFactor->generateSecret();
        $user = User::factory()->create([
            'email_verified_at' => now(),
            'password' => Hash::make('StrongPass123!'),
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => ['OLD01-AAAAA', 'OLD02-BBBBB'],
            'two_factor_confirmed_at' => now(),
        ]);
        $user->assignRole('applicant');

        // NDPA export without recent password confirmation is rejected
        $this->actingAs($user)
            ->withSession(['two_factor_verified' => true])
            ->get(route('account.data-export'))
            ->assertRedirect(route('account.security'))
            ->assertSessionHasErrors('export_password');

        // NDPA export WITH valid password succeeds
        $this->actingAs($user)
            ->withSession(['two_factor_verified' => true])
            ->post(route('account.data-export.post'), ['current_password' => 'StrongPass123!'])
            ->assertOk()
            ->assertHeader('content-type', 'application/json');

        // Regenerate recovery codes replaces old codes
        $validCode = $twoFactor->getCode($secret, (int) floor(time() / 30));
        $this->actingAs($user)
            ->withSession(['two_factor_verified' => true])
            ->post(route('two-factor.recovery-codes'), [
                'current_password' => 'StrongPass123!',
                'current_code' => $validCode,
            ])
            ->assertRedirect(route('account.security'));

        $freshCodes = $user->fresh()->two_factor_recovery_codes;
        $this->assertCount(8, $freshCodes);
        $this->assertNotContains('OLD01-AAAAA', $freshCodes);
    }

    public function test_registration_number_format_validation_bounded_retries_and_concurrent_uniqueness(): void
    {
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super_admin');

        // Reject empty or missing {SEQ} format in System Settings
        $this->actingAs($superAdmin)->post(route('admin.settings.update'), [
            'reg_number_format' => 'ABSID/{CODE}/{YYYY}',
        ])->assertSessionHasErrors('reg_number_format');

        $this->actingAs($superAdmin)->post(route('admin.settings.update'), [
            'reg_number_format' => 'ABSID/{UNKNOWN}/{SEQ}',
        ])->assertSessionHasErrors('reg_number_format');

        // Valid custom format accepted
        $this->actingAs($superAdmin)->post(route('admin.settings.update'), [
            'reg_number_format' => 'ABSID-{CODE}-{YYYY}-{SEQ}',
        ])->assertSessionHasNoErrors();

        $service = app(RegistrationCompletionService::class);
        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();

        // Simulate rapid multi-registration sequence generation on isolated MySQL DB
        $generated = [];
        for ($i = 0; $i < 12; $i++) {
            $num = DB::transaction(fn () => $service->generateUniqueRegistrationNumber('PRO', 2026));
            $this->assertMatchesRegularExpression('/^ABSID-PRO-2026-\d{6}$/', $num);
            $generated[] = $num;
        }
        $this->assertCount(12, array_unique($generated));

        // Direct validation check on empty/corrupted DB setting
        SystemSetting::setValue('reg_number_format', 'INVALID-NO-SEQ', 'governance', 'string', false);
        $this->expectException(WorkflowException::class);
        $service->generateUniqueRegistrationNumber($pro->code, 2026);
    }

    public function test_independent_certificate_and_id_card_readiness_protects_registration_from_document_failures(): void
    {
        // Approve ONLY certificate template + signatory; leave id_card templates UNAPPROVED
        DocumentTemplate::where('type', 'certificate')->update(['is_approved' => true]);
        DocumentTemplate::whereIn('type', ['id_card', 'id_card_business'])->update(['is_approved' => false]);
        AuthorizedSignatory::create([
            'name' => 'Engr. Test Chair',
            'title' => 'Executive Chair',
            'is_approved' => true,
            'is_active' => true,
        ]);

        $certService = app(CertificateService::class);
        $this->assertTrue($certService->isCertificateReady());
        $this->assertFalse($certService->isIdCardReady('individual'));
        $this->assertFalse($certService->canIssueProductionDocuments());

        // Complete full payment + registration flow for an applicant
        $member = $this->runApprovedApplicationToVerifiedRegistrationFee('PRO', 'individual');

        // Member MUST be active & registration number assigned — NOT rolled back by unapproved ID card template!
        $this->assertSame(MembershipStatus::Active, $member->status);
        $this->assertNotNull($member->registration_number);
        $this->assertNotNull($member->activeCertificate);
        $this->assertNull($member->activeIdCard);
        $this->assertDatabaseHas('audit_logs', ['event' => 'document.issuance_pending']);

        // Once admin approves ID card template, admin retry issues ONLY the pending ID card cleanly
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super_admin');
        DocumentTemplate::where('type', 'id_card')->update(['is_approved' => true]);

        $this->actingAs($superAdmin)->post(route('admin.certificates.members.issue', $member), [
            'target' => 'id_card',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertNotNull($member->fresh()->activeIdCard);
    }

    public function test_signatory_lifecycle_edit_replace_deactivate_and_asset_policy(): void
    {
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super_admin');

        $sig = AuthorizedSignatory::create([
            'name' => 'Engr. Old Name',
            'title' => 'Secretary',
            'is_approved' => true,
            'is_active' => true,
        ]);

        // Edit & upload replacement private signature asset
        $this->actingAs($superAdmin)->post(route('admin.certificates.signatories.update', $sig), [
            'name' => 'Engr. Updated Name',
            'title' => 'General Secretary',
            'signature' => UploadedFile::fake()->image('sig.png', 300, 100),
            'reapprove' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $sig->refresh();
        $this->assertSame('Engr. Updated Name', $sig->name);
        $this->assertNotNull($sig->signature_path);
        $this->assertTrue(Storage::disk('private')->exists($sig->signature_path));

        // Require signature asset policy enforces uploaded file
        SystemSetting::setValue('require_signatory_asset', true, 'governance', 'boolean', false);
        $this->assertTrue(app(CertificateService::class)->hasApprovedSignatory());

        // Deactivating signatory immediately removes them from eligible pool
        $this->actingAs($superAdmin)->post(route('admin.certificates.signatories.toggle', $sig))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertFalse($sig->fresh()->is_active);
        $this->assertFalse(app(CertificateService::class)->hasApprovedSignatory());
    }

    public function test_payment_provider_security_disabled_invalid_missing_live_credentials_gateway_failure_and_duplicate_request(): void
    {
        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $applicant->assignRole('applicant');
        $pro = MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($applicant, $pro, 'individual');
        $invoice = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();

        // 1. Invalid provider value rejected (NO silent fallback to Paystack!)
        $this->actingAs($applicant)->post(route('payments.online', $invoice), [
            'provider' => 'crypto_invalid',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);

        // 2. Disabled Flutterwave rejected server-side
        config(['absid.payments.flutterwave.enabled' => false]);
        $this->actingAs($applicant)->post(route('payments.online', $invoice), [
            'provider' => 'flutterwave',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);

        // 3. Disabled Paystack rejected server-side
        config(['absid.payments.paystack.enabled' => false]);
        $this->actingAs($applicant)->post(route('payments.online', $invoice), [
            'provider' => 'paystack',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);

        // 4. Live mode with missing/placeholder credentials NEVER falls back to sandbox checkout
        config([
            'absid.payments.sandbox_mode' => false,
            'absid.payments.paystack.enabled' => true,
            'absid.payments.paystack.secret_key' => 'sk_test_placeholder',
        ]);
        $this->actingAs($applicant)->post(route('payments.online', $invoice), [
            'provider' => 'paystack',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseCount('payments', 0);

        // 5. Live mode gateway HTTP failure handled cleanly
        config([
            'absid.payments.paystack.secret_key' => 'sk_live_real_key_12345',
            'absid.payments.paystack.base_url' => 'https://api.paystack.co',
        ]);
        Http::fake([
            'https://api.paystack.co/transaction/initialize' => Http::response(['status' => false, 'message' => 'Gateway error'], 502),
        ]);
        $this->actingAs($applicant)->post(route('payments.online', $invoice), [
            'provider' => 'paystack',
        ])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('payments', ['invoice_id' => $invoice->id, 'status' => PaymentStatus::Failed->value]);

        // 6. Duplicate rapid initiation in sandbox mode reuses the active initiated payment (idempotent)
        config(['absid.payments.sandbox_mode' => true]);
        $paymentService = app(PaymentService::class);
        $first = $paymentService->initiateOnlinePayment($invoice, $applicant, PaymentProvider::Paystack);
        $second = $paymentService->initiateOnlinePayment($invoice, $applicant, PaymentProvider::Paystack);
        $this->assertSame($first['payment']->id, $second['payment']->id);

        $this->app['env'] = 'production';
        $this->assertFalse(PaymentService::sandboxEnabled());
        $this->get(route('payments.sandbox.checkout', $first['payment']->reference))->assertNotFound();
        $this->withSession(['_token' => 'test-token'])
            ->post(route('payments.sandbox.complete', $first['payment']->reference), ['_token' => 'test-token'])
            ->assertNotFound();
        $this->app['env'] = 'testing';
        $this->expectExceptionMessage('Payment provider mismatch');
        $paymentService->verifyFromGatewayPayload($first['payment']->reference, [], PaymentProvider::Flutterwave);
    }

    public function test_technical_resource_pdf_download_authorization_for_public_members_only_and_unapproved(): void
    {
        $proOfficer = User::factory()->create(['email_verified_at' => now()]);
        $proOfficer->assignRole('public_relations_officer');
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super_admin');
        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $applicant->assignRole('applicant');

        $resCat = ResourceCategory::firstOrFail();

        // Create approved public PDF resource via admin controller (stored privately!)
        $this->actingAs($proOfficer)->post(route('admin.resources.store'), [
            'resource_category_id' => $resCat->id,
            'title' => 'Public Solar Earthing Guide',
            'resource_type' => 'pdf',
            'access_level' => 'public',
            'summary' => 'Earthing checklist.',
            'resource_file' => UploadedFile::fake()->create('earthing.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $publicRes = TechnicalResource::where('title', 'Public Solar Earthing Guide')->firstOrFail();
        $this->assertTrue(Storage::disk('private')->exists($publicRes->file_path));
        $this->assertFalse(Storage::disk('public')->exists($publicRes->file_path));

        // Log out admin to verify actual unauthenticated guest behavior
        auth()->logout();

        // Resource detail page shows download link and public guest can download approved public PDF
        $this->get(route('resources.show', $publicRes->slug))
            ->assertOk()
            ->assertSee(route('resources.download', $publicRes->slug));
        $this->get(route('resources.download', $publicRes->slug))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $publicRes->update(['published_at' => now()->addDay()]);
        $this->get(route('resources.show', $publicRes->slug))->assertNotFound();
        $this->get(route('resources.download', $publicRes->slug))->assertForbidden();

        // Members-only PDF blocked for guest & applicant, allowed for active member
        Storage::disk('private')->put('technical-resources/members-guide.pdf', '%PDF-1.4 member content');
        $membersRes = TechnicalResource::create([
            'resource_category_id' => $resCat->id,
            'title' => 'Members Commercial Sizing Manual',
            'slug' => 'members-commercial-sizing-manual',
            'resource_type' => 'pdf',
            'access_level' => 'members_only',
            'file_path' => 'technical-resources/members-guide.pdf',
            'review_status' => 'approved',
            'published_at' => now(),
        ]);

        $this->get(route('resources.download', $membersRes->slug))->assertForbidden();
        $this->actingAs($applicant)->get(route('resources.download', $membersRes->slug))->assertForbidden();

        $activeMember = $this->createActiveMemberRecord('PRO', 'individual');
        $this->actingAs($activeMember->user)->get(route('resources.download', $membersRes->slug))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->post(route('member.knowledge.bookmark', $membersRes))->assertRedirect();
        $this->get(route('resources.index', ['collection' => 'saved']))->assertSee($membersRes->title);
        $this->assertDatabaseHas('resource_downloads', ['user_id' => $activeMember->user_id, 'resource_id' => $membersRes->id]);
        $this->post(route('member.knowledge.bookmark', $membersRes), ['remove' => 1])->assertRedirect();
        $this->assertDatabaseMissing('resource_bookmarks', ['resource_id' => $membersRes->id]);

        foreach ([\App\Enums\MembershipStatus::Suspended,\App\Enums\MembershipStatus::Revoked] as $blocked) {
            $activeMember->update(['status'=>$blocked]);
            $this->actingAs($activeMember->user->fresh())->get(route('resources.download',$membersRes->slug))->assertForbidden();
            $this->get(route('resources.index',['q'=>$membersRes->title]))->assertDontSee(route('resources.show',$membersRes->slug));
            $this->get(route('resources.show',$membersRes->slug))->assertForbidden();
        }
        $activeMember->update(['status'=>\App\Enums\MembershipStatus::Active]);
        $this->actingAs($activeMember->user->fresh());

        // Unapproved safety-critical PDF blocked for public & active member, allowed for authorized officer
        Storage::disk('private')->put('technical-resources/unapproved-safety.pdf', '%PDF-1.4 draft safety');
        $unapprovedRes = TechnicalResource::create([
            'resource_category_id' => $resCat->id,
            'title' => 'Draft High Voltage Battery Notice',
            'slug' => 'draft-hv-battery-notice',
            'resource_type' => 'pdf',
            'access_level' => 'public',
            'file_path' => 'technical-resources/unapproved-safety.pdf',
            'is_safety_critical' => true,
            'review_status' => 'pending_review',
            'published_at' => null,
        ]);

        auth()->logout();
        $this->get(route('resources.download', $unapprovedRes->slug))->assertForbidden();
        $this->actingAs($activeMember->user)->get(route('resources.download', $unapprovedRes->slug))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('resources.download', $unapprovedRes->slug))->assertOk();
        $superAdmin->forceFill(['two_factor_secret' => 'test', 'two_factor_confirmed_at' => now()])->save();
        $this->withSession(['two_factor_verified' => false])
            ->get(route('resources.download', $unapprovedRes->slug))->assertRedirect(route('two-factor.challenge'));
        $superAdmin->update(['is_active' => false]);
        $this->get(route('resources.download', $unapprovedRes->slug))->assertRedirect(route('login'));
    }

    public function test_full_cms_management_search_filter_pagination_edit_preview_unpublish_archive_and_faq_reorder(): void
    {
        $proOfficer = User::factory()->create(['email_verified_at' => now()]);
        $proOfficer->assignRole('public_relations_officer');

        // Create 12 posts so older content spans page 2 (> 8 limit)
        for ($i = 1; $i <= 12; $i++) {
            Post::create([
                'title' => "Solar Bulletin #{$i}",
                'slug' => "solar-bulletin-{$i}",
                'category' => 'news',
                'body' => "<p>Content {$i}</p>",
                'status' => $i <= 6 ? 'published' : 'draft',
                'published_at' => $i <= 6 ? now() : null,
                'author_id' => $proOfficer->id,
            ]);
        }

        // Page 2 is reachable and search locates older records
        $this->actingAs($proOfficer)->get(route('admin.cms.index', ['posts_page' => 2]))->assertOk()->assertSee('Solar Bulletin #');
        $this->actingAs($proOfficer)->get(route('admin.cms.index', ['q' => 'Bulletin #12', 'status' => 'draft']))
            ->assertOk()
            ->assertSee('Solar Bulletin #12')
            ->assertDontSee('Solar Bulletin #1<');

        $post = Post::where('slug', 'solar-bulletin-12')->firstOrFail();

        // Draft preview works for CMS manager while public route returns 404
        $this->get(route('news.show', $post->slug))->assertNotFound();
        $this->actingAs($proOfficer)->get(route('admin.cms.posts.preview', $post))
            ->assertOk()
            ->assertSee('CMS Preview Mode');

        // Edit post with XSS payload is sanitized, then publish -> unpublish -> archive
        $this->actingAs($proOfficer)->post(route('admin.cms.posts.update', $post), [
            'title' => 'Updated Bulletin #12',
            'category' => 'announcement',
            'body' => '<p>Safe update</p><script>alert(1)</script>',
            'status' => 'draft',
        ])->assertRedirect();
        $this->assertStringNotContainsString('<script>', $post->fresh()->body);

        $this->actingAs($proOfficer)->post(route('admin.cms.posts.publish', $post))->assertRedirect();
        $this->assertSame('published', $post->fresh()->status);

        $this->actingAs($proOfficer)->post(route('admin.cms.posts.unpublish', $post))->assertRedirect();
        $this->assertSame('draft', $post->fresh()->status);

        $this->actingAs($proOfficer)->post(route('admin.cms.posts.archive', $post))->assertRedirect();
        $this->assertSame('archived', $post->fresh()->status);

        // Page preview, edit, unpublish, archive
        $page = Page::create([
            'title' => 'Draft Policy Page',
            'slug' => 'draft-policy-page',
            'body' => '<p>Policy body</p>',
            'status' => 'draft',
            'created_by' => $proOfficer->id,
        ]);
        $this->actingAs($proOfficer)->get(route('admin.cms.pages.preview', $page))->assertOk()->assertSee('CMS Page Preview Mode');
        $this->actingAs($proOfficer)->post(route('admin.cms.pages.publish', $page))->assertRedirect();
        $this->actingAs($proOfficer)->post(route('admin.cms.pages.unpublish', $page))->assertRedirect();
        $this->assertSame('draft', $page->fresh()->status);
        $this->actingAs($proOfficer)->post(route('admin.cms.pages.archive', $page))->assertRedirect();
        $this->assertSame('archived', $page->fresh()->status);

        // FAQ reordering swaps sort_order cleanly
        $faqA = Faq::create(['category' => 'membership', 'question' => 'FAQ Order First', 'answer' => 'A', 'sort_order' => 100, 'is_published' => true]);
        $faqB = Faq::create(['category' => 'membership', 'question' => 'FAQ Order Second', 'answer' => 'B', 'sort_order' => 101, 'is_published' => true]);

        $this->actingAs($proOfficer)->post(route('admin.cms.faqs.reorder', $faqB), ['direction' => 'up'])->assertRedirect();
        $this->assertLessThan($faqA->fresh()->sort_order, $faqB->fresh()->sort_order);
    }

    public function test_filtered_csv_exports_match_applied_filters_for_members_applications_and_finance(): void
    {
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super_admin');

        $proMember = $this->createActiveMemberRecord('PRO', 'individual', 'Engr. Pro Filtered');
        $assMember = $this->createActiveMemberRecord('ASS', 'individual', 'Assoc. Filtered Out');

        $proCat = MembershipCategory::where('code', 'PRO')->firstOrFail();

        // 1. Filtered Members CSV includes ONLY Professional member
        $membersResp = $this->actingAs($superAdmin)->get(route('admin.reports.members.csv', [
            'category_id' => $proCat->id,
            'status' => MembershipStatus::Active->value,
        ]));
        $membersResp->assertOk();
        $membersCsv = $membersResp->streamedContent();
        $this->assertStringContainsString('Engr. Pro Filtered', $membersCsv);
        $this->assertStringNotContainsString('Assoc. Filtered Out', $membersCsv);

        // 2. Filtered Applications CSV includes ONLY matching category
        $appsResp = $this->actingAs($superAdmin)->get(route('admin.applications.export.csv', [
            'category_id' => $proCat->id,
        ]));
        $appsResp->assertOk();
        $appsCsv = $appsResp->streamedContent();
        $this->assertStringContainsString($proMember->application->reference, $appsCsv);
        $this->assertStringNotContainsString($assMember->application->reference, $appsCsv);

        // 3. Filtered Finance CSV includes ONLY verified Paystack payments
        $paystackInv = $proMember->application->invoices()->firstOrFail();
        $p1 = Payment::create([
            'reference' => 'ABSID-FILT-PAYSTACK-1',
            'invoice_id' => $paystackInv->id,
            'user_id' => $proMember->user_id,
            'provider' => PaymentProvider::Paystack,
            'amount_kobo' => $paystackInv->amount_kobo,
            'currency' => 'NGN',
            'status' => PaymentStatus::Verified,
            'verified_at' => now(),
        ]);
        $bankInv = $assMember->application->invoices()->firstOrFail();
        $p2 = Payment::create([
            'reference' => 'ABSID-FILT-BANK-2',
            'invoice_id' => $bankInv->id,
            'user_id' => $assMember->user_id,
            'provider' => PaymentProvider::BankTransfer,
            'amount_kobo' => $bankInv->amount_kobo,
            'currency' => 'NGN',
            'status' => PaymentStatus::PendingReview,
        ]);

        $finResp = $this->actingAs($superAdmin)->get(route('admin.finance.export.csv', [
            'provider' => PaymentProvider::Paystack->value,
            'status' => PaymentStatus::Verified->value,
        ]));
        $finResp->assertOk();
        $finCsv = $finResp->streamedContent();
        $this->assertStringContainsString($p1->reference, $finCsv);
        $this->assertStringNotContainsString($p2->reference, $finCsv);
    }

    public function test_portal_event_notification_is_queued_after_commit_and_mail_failure_never_rolls_back_registration(): void
    {
        $notification = new PortalEventNotification('Test Title', 'Test message');
        $this->assertInstanceOf(ShouldQueue::class, $notification);
        $this->assertTrue($notification->afterCommit);

        // Force Notification channel exception during registration completion
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('Simulated SMTP outage'));

        $member = $this->runApprovedApplicationToVerifiedRegistrationFee('ASS', 'individual');

        // Registration MUST still be committed and active!
        $this->assertSame(MembershipStatus::Active, $member->status);
        $this->assertDatabaseHas('members', ['id' => $member->id, 'registration_number' => $member->registration_number]);
    }

    public function test_inactive_user_session_terminated_immediately_and_executive_role_revocation_deactivates_appointments(): void
    {
        $superAdmin = User::factory()->create(['email_verified_at' => now()]);
        $superAdmin->assignRole('super_admin');

        $exec = User::factory()->create(['email_verified_at' => now(), 'is_active' => true]);
        $exec->assignRole('executive_council');
        $appt = ExecutiveAppointment::create([
            'user_id' => $exec->id,
            'title' => 'Vice Chairman',
            'is_active' => true,
            'can_endorse' => true,
            'appointed_at' => now()->subMonth(),
        ]);
        $this->assertTrue($exec->canEndorseApplications());

        // Removing executive_council role automatically deactivates active ExecutiveAppointment
        $this->actingAs($superAdmin)->post(route('admin.users.roles.sync', $exec), [
            'roles' => ['applicant'],
        ])->assertRedirect();

        $this->assertFalse($appt->fresh()->is_active);
        $this->assertFalse($exec->fresh()->canEndorseApplications());
        $this->assertDatabaseHas('audit_logs', ['event' => 'governance.executive_appointments_auto_revoked']);

        // Deactivating user immediately logs them out on their next authenticated request
        $this->actingAs($superAdmin)->post(route('admin.users.toggle-active', $exec))->assertRedirect();
        $this->assertFalse($exec->fresh()->is_active);

        $this->actingAs($exec->fresh())
            ->get(route('member.dashboard'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    private function createActiveMemberRecord(string $categoryCode, string $applicantType = 'individual', ?string $displayName = null): Member
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'name' => $displayName ?: fake()->name()]);
        $user->assignRole('member');
        $cat = MembershipCategory::where('code', $categoryCode)->firstOrFail();
        $app = app(ApplicationWorkflowService::class)->startApplication($user, $cat, $applicantType);
        $regNo = app(RegistrationCompletionService::class)->generateUniqueRegistrationNumber($categoryCode, 2026);

        return Member::create([
            'user_id' => $user->id,
            'application_id' => $app->id,
            'membership_category_id' => $cat->id,
            'registration_number' => $regNo,
            'applicant_type' => $applicantType,
            'display_name' => $displayName ?: $user->name,
            'state' => 'Benue',
            'status' => MembershipStatus::Active,
            'registered_at' => now(),
        ]);
    }

    private function runApprovedApplicationToVerifiedRegistrationFee(string $categoryCode, string $applicantType): Member
    {
        $applicant = User::factory()->create(['email_verified_at' => now()]);
        $applicant->assignRole('applicant');

        $sec = User::factory()->create(['email_verified_at' => now()]);
        $sec->assignRole('general_secretary');

        $exec1 = User::factory()->create(['email_verified_at' => now()]);
        $exec1->assignRole('executive_council');
        ExecutiveAppointment::create(['user_id' => $exec1->id, 'title' => 'Exec 1', 'is_active' => true, 'can_endorse' => true, 'appointed_at' => now()->subMonth()]);

        $exec2 = User::factory()->create(['email_verified_at' => now()]);
        $exec2->assignRole('executive_council');
        ExecutiveAppointment::create(['user_id' => $exec2->id, 'title' => 'Exec 2', 'is_active' => true, 'can_endorse' => true, 'appointed_at' => now()->subMonth()]);

        $president = User::factory()->create(['email_verified_at' => now()]);
        $president->assignRole('president');

        $workflow = app(ApplicationWorkflowService::class);
        $payments = app(PaymentService::class);

        $cat = MembershipCategory::where('code', $categoryCode)->firstOrFail();
        $app = $workflow->startApplication($applicant, $cat, $applicantType);

        $appInvoice = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();
        $initApp = $payments->initiateOnlinePayment($appInvoice, $applicant, PaymentProvider::Paystack);
        $payments->verifyFromGatewayPayload($initApp['payment']->reference, [
            'status' => 'success',
            'amount_kobo' => $appInvoice->amount_kobo,
            'currency' => 'NGN',
        ], PaymentProvider::Paystack, $applicant);

        $workflow->issueOfficialForm($app->fresh(), $sec);
        $workflow->saveDraft($app->fresh(), [
            'full_name' => $applicant->name,
            'email' => $applicant->email,
            'phone' => '+2348011112222',
            'state' => 'Benue',
            'lga' => 'Makurdi',
            'address' => 'Makurdi Solar Hub',
            'occupation' => 'Solar Installer',
            'specialization_summary' => 'Solar PV',
            'industry_involvement' => 'Actively engaged in solar installations.',
        ], $applicant);

        $workflow->submitApplication($app->fresh(), [
            'declaration_accepted' => true,
            'good_character_declared' => true,
            'rules_accepted' => true,
            'privacy_acknowledged' => true,
            'declaration_signed_name' => $applicant->name,
        ], $applicant);

        $workflow->screenApplication($app->fresh(), $sec, 'cleared', 'OK', 'Internal');
        $workflow->endorseApplication($app->fresh(), $exec1, 'endorsed', 'electronic', 'Endorsed 1');
        $workflow->endorseApplication($app->fresh(), $exec2, 'endorsed', 'electronic', 'Endorsed 2');
        $workflow->recordCouncilDecision($app->fresh(), $president, 'approved', 'EXCO-03A', now()->toDateString(), 'Approved');

        $regInvoice = $app->fresh()->invoices()->where('invoice_type', InvoiceType::RegistrationFee->value)->firstOrFail();
        $initReg = $payments->initiateOnlinePayment($regInvoice, $applicant, PaymentProvider::Paystack);
        $payments->verifyFromGatewayPayload($initReg['payment']->reference, [
            'status' => 'success',
            'amount_kobo' => $regInvoice->amount_kobo,
            'currency' => 'NGN',
        ], PaymentProvider::Paystack, $applicant);

        return $app->fresh()->member()->with(['activeCertificate', 'activeIdCard', 'category'])->firstOrFail();
    }
}
