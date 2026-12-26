<?php

namespace Tests\Feature\PublicSite;

use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicWebsiteSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductionSeeder::class);
    }

    public function test_public_pages_load_with_authoritative_absid_content_and_security_headers(): void
    {
        $home = $this->get('/');
        $home->assertOk()
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('images/absid-logo.png')
            ->assertSee('favicon.ico')
            ->assertSee('Powering a Sustainable Future Through Professional Excellence.')
            ->assertSee('Vision')
            ->assertSee('Mission')
            ->assertSee('Objectives')
            ->assertDontSee('A. Vision')
            ->assertDontSee('B. Mission')
            ->assertDontSee('C. Objectives')
            ->assertSee('To be a credible, professional, and technically competent body, promoting sustainable renewable-energy access, professional standards, economic development, and environmental sustainability.')
            ->assertSee('Uniting solar-energy professionals, practitioners, and businesses for capacity building, technical standards advancement, and professional development for responsible industry growth.')
            ->assertSee('To promote professionalism, competence, and ethical conduct among members without bias to tribal or religious affiliations.')
            ->assertSee('Foster better relationships among all players in the Solar industry and the general public.')
            ->assertSee('Membership of the Association shall consist of the following three categories:')
            ->assertSee('Solar Engineers, Dealers, Installers, Technicians, and Consultants.')
            ->assertSee('Become a Member')
            ->assertSee('Verify a Member');

        $this->get('/about')->assertOk()
            ->assertSee('Vision, Mission, Objectives, and Membership Criteria of the Association')
            ->assertSee('Vision')
            ->assertSee('Mission')
            ->assertSee('Objectives')
            ->assertDontSee('A. Vision')
            ->assertDontSee('B. Mission')
            ->assertDontSee('C. Objectives')
            ->assertSee('Eligibility')
            ->assertSee('Membership of the Association shall consist of the following three categories:')
            ->assertSee('Solar Engineers, Dealers, Installers, Technicians, and Consultants.');

        $this->get('/membership')->assertOk()
            ->assertSee('Eligibility')
            ->assertSee('Membership Categories')
            ->assertSee('Membership of the Association shall consist of the following three categories:')
            ->assertSee('Solar Engineers, Dealers, Installers, Technicians, and Consultants.')
            ->assertSee('Admission and Registration Procedure');

        $this->get('/news')->assertOk()
            ->assertSee('ABSID Digital Membership Portal')
            ->assertSee('images/news/solar-portal-verification.jpg')
            ->assertSee('LiFePO4 Lithium vs. Tubular Lead-Acid Batteries')
            ->assertDontSee('No published news articles or announcements yet.');

        $this->get('/news/absid-digital-membership-portal-and-online-verification-live')
            ->assertOk()
            ->assertSee('images/news/solar-portal-verification.jpg')
            ->assertSee('Illustrative renewable-energy graphic');

        // Q1 2027 training, refresher courses, workshops, safety & mentorship programmes
        $this->get('/training')->assertOk()
            ->assertSee('Q1 2027 Routine Solar PV Installer Training')
            ->assertSee('Safety Awareness Session')
            ->assertSee('Installer Refresher Course')
            ->assertSee('Q1 2027 Mentorship Programme')
            ->assertDontSee('No training programmes or events have been published yet.');

        $this->get('/training/q1-2027-routine-solar-pv-installer-training-makurdi')->assertOk()
            ->assertSee('Q1 2027 Routine Solar PV Installer Training');

        // Interim Media Gallery albums & illustrative photos load via /media/files/{media}
        $this->get('/gallery')->assertOk()
            ->assertSee('Solar PV Installations')
            ->assertSee('Technical Workshops &amp; Safety', false)
            ->assertSee('Commercial Rooftop Solar PV Array (Illustrative)')
            ->assertSee('Illustrative Image')
            ->assertDontSee('Association photographs will appear here once uploaded');

        $galleryItem = \App\Models\MediaItem::where('file_path', 'gallery/gallery_rooftop_pv_array.jpg')->firstOrFail();
        $this->get(route('media.file', $galleryItem))->assertOk();

        $this->get('/contact')->assertOk()
            ->assertSee('#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State')
            ->assertSee('+234(0) 803 636 1418')
            ->assertSee('absedi.ng@gmail.com');

        // All 12 technical resource categories have published interim reference notes
        $this->get('/resources')->assertOk()
            ->assertSee('Solar PV Array Site Survey, Mounting')
            ->assertSee('DC &amp; AC Electrical Safety Essentials', false)
            ->assertDontSee('No approved technical resources published in this category yet.');

        $this->assertSame(12, \App\Models\ResourceCategory::count());
        foreach (\App\Models\ResourceCategory::all() as $rc) {
            $note = \App\Models\TechnicalResource::where('resource_category_id', $rc->id)->released()->first();
            $this->assertNotNull($note, "Missing published interim note for category {$rc->name}");
            $this->get(route('resources.show', $note->slug))
                ->assertOk()
                ->assertSee($note->title)
                ->assertSee('Interim Reference Note');
        }

        $admin = \App\Models\User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin)
            ->get(route('admin.certificates.letterhead'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        auth()->logout();

        foreach ([
            '/about',
            '/membership',
            '/directory',
            '/verify',
            '/training',
            '/resources',
            '/news',
            '/gallery',
            '/partners',
            '/welfare',
            '/contact',
            '/p/privacy-policy',
            '/p/terms-of-use',
            '/p/accessibility',
            '/p/code-of-conduct',
            '/sitemap.xml',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_all_site_pages_are_editable_by_admin_and_reflect_updates_safely(): void
    {
        $admin = \App\Models\User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');

        $applicant = \App\Models\User::factory()->create(['email_verified_at' => now()]);
        $applicant->assignRole('applicant');

        // All 12 core site pages + 4 governance pages exist and are editable by admin
        $allExpectedSlugs = array_merge(array_keys(\App\Models\Page::SITE_PAGE_ROUTES), [
            'privacy-policy', 'terms-of-use', 'accessibility', 'code-of-conduct',
        ]);
        foreach ($allExpectedSlugs as $slug) {
            $page = \App\Models\Page::where('slug', $slug)->firstOrFail();
            $this->actingAs($admin)->get(route('admin.cms.pages.edit', $page))->assertOk()->assertSee($page->title);
            $this->actingAs($applicant)->get(route('admin.cms.pages.edit', $page))->assertForbidden();
        }

        // Edit every core site page and confirm live public page reflects sanitized updates
        foreach (\App\Models\Page::SITE_PAGE_ROUTES as $slug => $routeName) {
            $page = \App\Models\Page::where('slug', $slug)->firstOrFail();
            $newTitle = 'Editable '.ucfirst($slug).' Heading 2026';
            $newExcerpt = 'Updated '.ucfirst($slug).' subtitle text.';
            $newBody = '<p>Admin editable content for '.$slug.'.</p><script>alert("xss")</script>';

            $this->actingAs($admin)
                ->post(route('admin.cms.pages.update', $page), [
                    'title' => $newTitle,
                    'slug' => $slug,
                    'excerpt' => $newExcerpt,
                    'body' => $newBody,
                    'meta_title' => $newTitle.' — ABSID',
                    'meta_description' => $newExcerpt,
                    'status' => 'published',
                ])
                ->assertRedirect();

            // Admin sees "Edit This Page" shortcut on the live page
            $this->actingAs($admin)
                ->get(route($routeName))
                ->assertOk()
                ->assertSee('Edit This Page');

            // Guest sees updated heading, subtitle, and sanitized body without script tags or admin button
            auth()->logout();
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee($newTitle)
                ->assertSee($newExcerpt)
                ->assertSee('Admin editable content for '.$slug.'.')
                ->assertDontSee('<script>')
                ->assertDontSee('Edit This Page');
        }

        // Canonical redirect from /p/about -> /about and zero duplicate /p/about in sitemap.xml
        $this->get('/p/about')->assertStatus(301)->assertRedirect(route('about'));
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('about'))
            ->assertDontSee('/p/about');
    }

    public function test_system_settings_survive_database_cache_serialization_and_official_application_form_works(): void
    {
        // Regression test for Laravel 13 serializable_classes=false on database cache store
        config(['cache.default' => 'database']);
        \Illuminate\Support\Facades\Cache::store('database')->flush();

        $vision = \App\Models\SystemSetting::getValue('org_vision');
        $mission = \App\Models\SystemSetting::getValue('org_mission');
        $objectives = \App\Models\SystemSetting::getValue('org_objectives', []);
        $this->assertNotEmpty($vision);
        $this->assertNotEmpty($mission);
        $this->assertCount(7, $objectives);

        // Second read hits serialized database cache and must still return exact values (not null)
        $this->assertSame($vision, \App\Models\SystemSetting::getValue('org_vision'));
        $this->assertSame($mission, \App\Models\SystemSetting::getValue('org_mission'));
        $this->assertCount(7, \App\Models\SystemSetting::getValue('org_objectives', []));

        // Public blank official Membership Application Form PDF downloads cleanly
        $this->get(route('membership.form.download'))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // Admin can edit Vision, Mission & Objectives directly from the About page editor
        $admin = \App\Models\User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');
        $aboutPage = \App\Models\Page::where('slug', 'about')->firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.cms.pages.edit', $aboutPage))
            ->assertOk()
            ->assertSee('Official Vision, Mission')
            ->assertSee($vision);

        // Applicant completes Sections A-D of the official fillable form and downloads pre-filled PDF
        $applicant = \App\Models\User::factory()->create(['email_verified_at' => now()]);
        $applicant->assignRole('applicant');
        $otherApplicant = \App\Models\User::factory()->create(['email_verified_at' => now()]);
        $otherApplicant->assignRole('applicant');

        $category = \App\Models\MembershipCategory::where('code', 'PRO')->firstOrFail();
        $workflow = app(\App\Services\Workflow\ApplicationWorkflowService::class);
        $app = $workflow->startApplication($applicant, $category, 'individual');
        $app->update([
            'status' => \App\Enums\ApplicationStatus::Draft,
            'form_issued_at' => now(),
            'form_issued_by' => $admin->id,
        ]);

        $this->actingAs($applicant)
            ->post(route('member.application.draft', $app), [
                '_official_form_fields' => '1',
                'applicant_type' => 'individual',
                'full_name' => 'Engr. Terfa Orkaa',
                'age_range' => '31 - 40 yrs',
                'gender' => 'Male',
                'nationality' => 'Nigerian',
                'address' => '12 Gboko Road, Makurdi',
                'town' => 'Makurdi',
                'lga' => 'Makurdi',
                'state' => 'Benue',
                'phone' => '+2348030001122',
                'alt_phone' => '+2348050003344',
                'email' => $applicant->email,
                'business_name' => 'Benue Clean Solar Ltd',
                'business_address' => 'Suite 4, Wurukum Plaza, Makurdi',
                'occupation' => 'Lead Solar Engineer',
                'experience_years' => 6,
                'nature_of_work' => ['Solar installer', 'Design/consultancy'],
                'main_products_services' => 'Hybrid inverters, LiFePO4 battery banks, residential PV',
                'areas_of_operation' => 'Benue State & North Central',
                'qualifications' => 'B.Eng Electrical Engineering, COREN',
                'membership_reasons' => ['Professional networking', 'Standards and professional practice'],
                'contribution_areas' => ['Technical training', 'Standards/safety'],
                'trade_associations' => 'NSE, REAN',
                'referee_1_name' => 'Engr. Bem Akor',
                'referee_1_org_position' => 'Director, SunTech Makurdi',
                'referee_1_phone' => '+2348039990001',
                'referee_2_name' => 'Dr. Dooshima Agber',
                'referee_2_org_position' => 'HOD Electrical, JOSTUM',
                'referee_2_phone' => '+2348039990002',
            ])
            ->assertRedirect();

        $profile = $app->fresh('profile')->profile;
        $this->assertSame('31 - 40 yrs', $profile->age_range);
        $this->assertSame(['Solar installer', 'Design/consultancy'], $profile->nature_of_work);
        $this->assertSame(['Technical training', 'Standards/safety'], $profile->contribution_areas);
        $this->assertSame('Engr. Bem Akor', $profile->referee_1_name);
        $this->assertSame('Dr. Dooshima Agber', $profile->referee_2_name);

        // /apply and /member/application-form navigate cleanly to the applicant's issued form
        auth()->logout();
        $this->get(route('membership.apply'))->assertRedirect(route('register'));
        $this->actingAs($applicant)->get(route('membership.apply'))->assertRedirect(route('member.application.form'));
        $this->actingAs($applicant)->get(route('member.application.form'))->assertRedirect(route('member.application.show', $app));

        // Auto-save persists exact step & focused field, and reopening form resumes precisely there
        $this->actingAs($applicant)
            ->postJson(route('member.application.autosave', $app), [
                '_official_form_fields' => '1',
                'full_name' => 'Engr. Terfa Orkaa',
                'phone' => '+2348030001122',
                'state' => 'Benue',
                'address' => '12 Gboko Road, Makurdi',
                'referee_1_name' => 'Engr. Bem Akor',
                'last_step' => 3,
                'last_focused_field' => 'referee_1_name',
            ])
            ->assertOk()
            ->assertJson([
                'saved' => true,
                'last_step' => 3,
                'last_focused_field' => 'referee_1_name',
            ]);

        $this->actingAs($otherApplicant)
            ->postJson(route('member.application.autosave', $app), ['last_step' => 2])
            ->assertForbidden();

        // Dashboard shows "Resume Application Form" with exact saved section, and opening form resumes at step 3 + referee_1_name
        $this->actingAs($applicant)
            ->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('Resume Application Form (C &amp; D. Interest &amp; Referees)', false);

        $this->actingAs($applicant)
            ->get(route('member.application.show', $app))
            ->assertOk()
            ->assertViewHas('initialStep', 3)
            ->assertViewHas('lastFocusedField', 'referee_1_name')
            ->assertSee('absidApplicationWizard', false);

        // Admin configures Manual Bank Transfer details and applicants see them immediately
        $this->actingAs($otherApplicant)
            ->post(route('admin.finance.bank-details.update'), ['bank_name' => 'Blocked Bank'])
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.finance.bank-details.update'), [
                'bank_name' => 'Zenith Bank Plc',
                'bank_account_name' => 'Association of Benue Solar Installers and Dealers',
                'bank_account_number' => '1012345678',
                'bank_instructions' => 'Use your invoice number as narration and upload receipt.',
            ])
            ->assertRedirect();

        $this->actingAs($applicant)
            ->get(route('member.invoices.index'))
            ->assertOk()
            ->assertSee('Direct Bank Transfer (Alternative to Paystack)')
            ->assertSee('Zenith Bank Plc')
            ->assertSee('1012345678')
            ->assertSee('Use your invoice number as narration and upload receipt.');

        auth()->logout();
        $this->get(route('membership.info'))
            ->assertOk()
            ->assertSee('Zenith Bank Plc')
            ->assertSee('1012345678');

        // Pre-filled PDF available to owner and admin, forbidden to other applicants
        $this->actingAs($applicant)->get(route('member.application.pdf', $app))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($otherApplicant)->get(route('member.application.pdf', $app))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.applications.pdf', $app))->assertOk()->assertHeader('content-type', 'application/pdf');

        // Admin user search, profile edit, manual email verification, and secure password reset
        $targetUser = \App\Models\User::factory()->create([
            'name' => 'Old User Name',
            'email' => 'olduser@example.test',
            'phone' => '+2348011112222',
            'email_verified_at' => null,
            'password' => \Illuminate\Support\Facades\Hash::make('OldPass123'),
        ]);
        $targetUser->assignRole('applicant');

        // Unauthorized non-admin blocked from editing/resetting users
        $this->actingAs($applicant)->post(route('admin.users.update', $targetUser), ['name' => 'Hack', 'email' => 'hack@example.test'])->assertForbidden();
        $this->actingAs($applicant)->post(route('admin.users.reset-password', $targetUser), ['password' => 'NewPass123', 'password_confirmation' => 'NewPass123'])->assertForbidden();

        // Super admin edits profile, marks email verified, sends reset link, and resets password securely
        $this->actingAs($admin)
            ->post(route('admin.users.update', $targetUser), [
                'name' => 'Updated Solar Member',
                'email' => 'updateduser@example.test',
                'phone' => '+2348099998888',
            ])
            ->assertRedirect();
        $targetUser->refresh();
        $this->assertSame('Updated Solar Member', $targetUser->name);
        $this->assertSame('updateduser@example.test', $targetUser->email);
        $this->assertSame('+2348099998888', $targetUser->phone);

        $this->actingAs($admin)
            ->post(route('admin.users.verify-email', $targetUser))
            ->assertRedirect();
        $this->assertTrue($targetUser->fresh()->hasVerifiedEmail());

        $this->actingAs($admin)
            ->post(route('admin.users.reset-password', $targetUser), [
                'password' => 'NewStrong99',
                'password_confirmation' => 'NewStrong99',
            ])
            ->assertRedirect();
        $targetUser->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewStrong99', $targetUser->password));
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('OldPass123', $targetUser->password));

        // Audit log recorded without leaking plaintext password
        $resetAudit = \App\Models\AuditLog::where('event', 'security.user_password_admin_reset')->latest('id')->firstOrFail();
        $this->assertStringNotContainsString('NewStrong99', json_encode($resetAudit->new_values));

        // Search finds updated user
        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'updateduser@example.test']))
            ->assertOk()
            ->assertSee('Updated Solar Member');
    }
}
