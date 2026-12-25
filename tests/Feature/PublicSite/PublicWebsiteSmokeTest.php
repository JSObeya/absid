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
}
