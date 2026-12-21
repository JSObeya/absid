<?php

namespace Tests\Feature\Operations;

use App\Models\Page;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CmsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_overview_permissions_and_page_integrity(): void
    {
        $this->seed(ProductionSeeder::class);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('admin.access');
        $this->actingAs($user)->get(route('admin.cms.overview'))->assertForbidden();
        $user->givePermissionTo('cms.manage');
        $data = ['title' => 'Sample', 'body' => '<a href="https://example.org">Read</a>', 'status' => 'published'];
        $this->post(route('admin.cms.pages.store'), $data)->assertSessionHasNoErrors();
        $page = Page::whereSlug('sample')->firstOrFail();
        $this->assertSame('pending_approval', $page->status);
        $this->assertStringContainsString('https://example.org', $page->body);
        $this->get(route('admin.cms.overview'))->assertOk()->assertSee('Sample');
        $this->post(route('admin.cms.pages.store'), ['body' => 'overwrite'] + $data)->assertSessionHasErrors('slug');
        $this->assertSame($page->body, $page->fresh()->body);
        $this->post(route('admin.cms.pages.publish', $page))->assertForbidden();
        $this->post(route('admin.cms.announcements.store'), $data)->assertForbidden();
    }
}
