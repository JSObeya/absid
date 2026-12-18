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
            ->assertSee('Powering a Sustainable Future Through Professional Excellence.')
            ->assertSee('To be a credible, professional, and technically competent body')
            ->assertSee('Uniting solar-energy professionals, practitioners, and businesses')
            ->assertSee('without bias to tribal or religious affiliations')
            ->assertSee('Become a Member')
            ->assertSee('Verify a Member');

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
