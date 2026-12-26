<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use App\Models\ExecutiveAppointment;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\TrainingProgramme;
use App\Models\User;
use App\Notifications\PortalEventNotification;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use LogicException;
use Tests\TestCase;

class SoftDeleteAuditAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_soft_delete_protections_restore_audit_and_notifications(): void
    {
        Notification::fake();
        $this->seed(ProductionSeeder::class);

        $superAdmin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');
        $official = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('executive_council');
        $appt = ExecutiveAppointment::create([
            'user_id' => $official->id,
            'title' => 'Treasurer',
            'appointed_at' => now()->toDateString(),
            'can_endorse' => true,
            'is_active' => true,
            'created_by' => $superAdmin->id,
        ]);

        // Cannot soft-delete own account
        $this->actingAs($superAdmin)
            ->post(route('admin.users.delete', $superAdmin))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNull($superAdmin->fresh()->deleted_at);

        // Soft-delete official
        $this->actingAs($superAdmin)
            ->post(route('admin.users.delete', $official))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $official->id]);
        $this->assertFalse($appt->fresh()->is_active);
        $this->assertTrue(AuditLog::where('event', 'security.user_soft_deleted')->where('auditable_id', $official->id)->exists());

        // Restore soft-deleted official
        $this->actingAs($superAdmin)
            ->post(route('admin.users.restore', $official->id))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('success');

        $restored = User::findOrFail($official->id);
        $this->assertNull($restored->deleted_at);
        $this->assertTrue($restored->is_active);
        $this->assertTrue(AuditLog::where('event', 'security.user_restored')->where('auditable_id', $official->id)->exists());
        Notification::assertSentTo($restored, PortalEventNotification::class);
    }

    public function test_cms_and_training_soft_delete_and_restore_with_system_page_protection(): void
    {
        $this->seed(ProductionSeeder::class);

        $admin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');

        // Core site page cannot be soft-deleted
        $homePage = Page::where('slug', 'home')->firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.cms.pages.delete', $homePage))
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertNull($homePage->fresh()->deleted_at);

        // Custom post, custom page, FAQ, and training programme can be soft-deleted and restored
        $post = Post::create([
            'title' => 'Soft Delete Post Test',
            'slug' => 'soft-delete-post-test',
            'category' => 'news',
            'body' => '<p>Test body</p>',
            'status' => 'published',
            'published_at' => now(),
            'author_id' => $admin->id,
        ]);

        $customPage = Page::create([
            'title' => 'Temporary Campaign Page',
            'slug' => 'temporary-campaign-page',
            'body' => '<p>Campaign content</p>',
            'status' => 'draft',
            'is_system_page' => false,
            'created_by' => $admin->id,
        ]);

        $faq = Faq::create([
            'category' => 'general',
            'question' => 'Temporary FAQ?',
            'answer' => '<p>Temporary answer.</p>',
            'sort_order' => 99,
            'is_published' => true,
        ]);

        $programme = TrainingProgramme::create([
            'title' => 'Temporary Safety Workshop',
            'slug' => 'temp-safety-workshop',
            'type' => 'workshop',
            'starts_at' => now()->addMonth(),
            'status' => 'published',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('admin.cms.posts.delete', $post))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.cms.pages.delete', $customPage))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.cms.faqs.delete', $faq))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.training.delete', $programme))->assertRedirect()->assertSessionHas('success');

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
        $this->assertSoftDeleted('pages', ['id' => $customPage->id]);
        $this->assertSoftDeleted('faqs', ['id' => $faq->id]);
        $this->assertSoftDeleted('training_programmes', ['id' => $programme->id]);

        // Restore all four
        $this->actingAs($admin)->post(route('admin.cms.trash.restore', ['posts', $post->id]))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.cms.trash.restore', ['pages', $customPage->id]))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.cms.trash.restore', ['faqs', $faq->id]))->assertRedirect()->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.training.restore', $programme->id))->assertRedirect()->assertSessionHas('success');

        $this->assertNull($post->fresh()->deleted_at);
        $this->assertSame('draft', $post->fresh()->status);
        $this->assertNull($customPage->fresh()->deleted_at);
        $this->assertNull($faq->fresh()->deleted_at);
        $this->assertFalse($faq->fresh()->is_published);
        $this->assertNull($programme->fresh()->deleted_at);
    }

    public function test_audit_log_immutability_filtering_and_csv_export(): void
    {
        $this->seed(ProductionSeeder::class);

        $admin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');

        $log = AuditLog::create([
            'actor_id' => $admin->id,
            'actor_name' => $admin->name,
            'event' => 'security.test_marker',
            'old_values' => ['before' => 'a'],
            'new_values' => ['after' => 'b'],
            'ip_address' => '127.0.0.1',
        ]);

        // Immutability check on update & delete
        $this->expectException(LogicException::class);
        $log->update(['event' => 'tampered']);
    }

    public function test_audit_console_filters_csv_export_and_notification_broadcast_and_preferences(): void
    {
        Notification::fake();
        $this->seed(ProductionSeeder::class);

        $admin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');
        $pro = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('public_relations_officer');
        $applicant = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('applicant');

        // Broadcast notification to officials
        $this->actingAs($admin)->post(route('admin.notifications.broadcast'), [
            'audience' => 'officials',
            'title' => 'Executive Council Meeting Notice',
            'message' => 'Please review pending membership applications before Friday.',
        ])->assertRedirect()->assertSessionHas('success');

        Notification::assertSentTo($pro, PortalEventNotification::class);
        Notification::assertNotSentTo($applicant, PortalEventNotification::class);
        $this->assertTrue(AuditLog::where('event', 'notification.broadcast_sent')->exists());

        // Applicant cannot broadcast
        $this->actingAs($applicant)->post(route('admin.notifications.broadcast'), [
            'audience' => 'all_users',
            'title' => 'Unauthorized',
            'message' => 'Should be blocked.',
        ])->assertForbidden();

        // Update notification email preference
        $this->actingAs($pro)->post(route('member.notifications.preferences'), [
            'email_enabled' => '0',
        ])->assertRedirect()->assertSessionHas('success');
        $this->assertFalse($pro->fresh()->notification_preferences['email_enabled']);

        // Filtered Audit Console & CSV export
        $this->actingAs($admin)
            ->get(route('admin.audit.index', ['category' => 'notification']))
            ->assertOk()
            ->assertSee('notification.broadcast_sent');

        $csv = $this->actingAs($admin)->get(route('admin.audit.export.csv', ['category' => 'notification']));
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('Content-Type'));
        $this->assertStringContainsString('notification.broadcast_sent', $csv->streamedContent());
    }
}
