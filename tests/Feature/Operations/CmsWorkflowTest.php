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
        $change = fn ($action) => route('admin.cms.change', ['pages', $page, $action]);
        $this->post($change('approve'))->assertForbidden();
        $user->givePermissionTo('cms.publish');
        $this->post($change('correct'), ['comment' => 'Check wording'])->assertRedirect();
        $this->post($change('submit'))->assertRedirect();
        $this->post($change('approve'))->assertRedirect();
        $this->post($change('schedule'), ['date' => now()->addHour()->timezone('Africa/Lagos')->format('Y-m-d\TH:i')])->assertRedirect();
        $service = app(\App\Services\ContentRevisionService::class);
        $service->publishDue();
        $this->get(route('page.show', $page->slug))->assertNotFound();
        $this->travel(61)->minutes();
        $service->publishDue();
        $service->publishDue();
        $this->assertSame('published', $page->fresh()->status);
        $this->get(route('admin.cms.history', ['pages',$page]))->assertOk()->assertSee('Check wording');
        $this->assertSame(6, $service->history('pages', $page->id)->count());
        $this->post($change('restore'), ['version' => 1])->assertRedirect();
        $this->assertSame('draft', $page->fresh()->status);
        $this->assertNull($page->fresh()->approved_by);
    }
}
