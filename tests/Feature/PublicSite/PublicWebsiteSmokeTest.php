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
            ->assertSee('To be a credible, professional, and technically competent body')
            ->assertSee('Uniting solar-energy professionals, practitioners, and businesses')
            ->assertSee('without bias to tribal or religious affiliations')
            ->assertSee('Become a Member')
            ->assertSee('Verify a Member');

        $this->get('/about')->assertOk()
            ->assertSee('A. Vision')
            ->assertSee('B. Mission')
            ->assertSee('C. Objectives');

        $this->get('/membership')->assertOk()
            ->assertSee('Eligibility')
            ->assertSee('Admission and Registration Procedure');

        $this->get('/contact')->assertOk()
            ->assertSee('#4, Kashim Ibrahim Road, Old G.R.A Makurdi, Benue State')
            ->assertSee('+234(0) 803 636 1418')
            ->assertSee('absedi.ng@gmail.com');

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
}
