<?php

namespace Tests\Feature\Operations;

use App\Models\EventRegistration;
use App\Models\Post;
use App\Models\TrainingProgramme;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationsAndCmsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductionSeeder::class);
    }

    public function test_cms_publishing_sanitizes_xss_and_renders_publicly(): void
    {
        $pro = User::factory()->create(['email_verified_at' => now()]);
        $pro->assignRole('public_relations_officer');

        $this->actingAs($pro)->post(route('admin.cms.posts.store'), [
            'title' => 'Benue Solar Safety Briefing',
            'category' => 'safety_campaign',
            'excerpt' => 'Safe PV installation guidelines.',
            'body' => '<p>Follow electrical earthing standards.</p><script>alert("xss")</script>',
            'status' => 'published',
        ])->assertRedirect();

        $post = Post::where('title', 'Benue Solar Safety Briefing')->firstOrFail();
        $this->assertStringNotContainsString('<script>', $post->body);

        $this->get(route('news.show', $post->slug))
            ->assertOk()
            ->assertSee('Follow electrical earthing standards.')
            ->assertDontSee('<script>', false);
    }

    public function test_training_capacity_waitlist_attendance_and_dashboard_csv_exports(): void
    {
        $trainer = User::factory()->create(['email_verified_at' => now()]);
        $trainer->assignRole('training_officer');

        $prog = TrainingProgramme::create([
            'title' => 'Solar PV Earthing & Surge Protection Refresher',
            'slug' => 'solar-pv-earthing-refresher',
            'type' => 'refresher_course',
            'starts_at' => now()->addWeeks(2),
            'capacity' => 1,
            'status' => 'published',
            'created_by' => $trainer->id,
        ]);

        // First registrant -> registered
        $this->post(route('training.register', $prog), [
            'participant_name' => 'Installer One',
            'participant_email' => 'one@example.com',
        ])->assertRedirect();

        // Second registrant exceeds capacity (1) -> waitlisted
        $this->post(route('training.register', $prog), [
            'participant_name' => 'Installer Two',
            'participant_email' => 'two@example.com',
        ])->assertRedirect();

        $reg1 = EventRegistration::where('participant_email', 'one@example.com')->firstOrFail();
        $reg2 = EventRegistration::where('participant_email', 'two@example.com')->firstOrFail();
        $this->assertSame('registered', $reg1->status);
        $this->assertSame('waitlisted', $reg2->status);

        // Training Officer marks attendance -> issues distinct training participation certificate
        $this->actingAs($trainer)->post(route('admin.training.attend', $reg1))->assertRedirect();
        $this->assertSame('attended', $reg1->fresh()->status);
        $this->assertNotNull($reg1->fresh()->certificate_number);

        // Dashboard & CSV report accuracy
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Executive Analytics Dashboard');
        $this->actingAs($admin)->get(route('admin.reports.members.csv'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }
}
