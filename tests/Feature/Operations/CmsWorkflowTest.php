<?php

namespace Tests\Feature\Operations;

use App\Http\Controllers\Admin\ResourceReviewController;
use App\Models\Announcement;
use App\Models\MediaItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\ResourceCategory;
use App\Models\SystemSetting;
use App\Models\TechnicalResource;
use App\Models\User;
use App\Notifications\TechnicalReviewReminder;
use App\Services\ContentRevisionService;
use App\Services\ReviewReminderService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CmsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_approval_archive_and_editor_image_boundaries(): void
    {
        $this->seed(ProductionSeeder::class);
        $editor=User::factory()->create(['email_verified_at'=>now()])->assignRole('public_relations_officer');
        $officer=User::factory()->create();
        $appointment=\App\Models\ExecutiveAppointment::create(['user_id'=>$officer->id,'title'=>'Test office',
            'appointed_at'=>today(),'notes'=>'Private appointment notes','can_endorse'=>false]);
        $this->actingAs($editor)->get(route('about'))->assertDontSee($officer->name);
        $this->post(route('admin.cms.profile',$appointment),['public_bio'=>'Approved fixture','approved'=>1,'can_endorse'=>1])->assertRedirect();
        $this->assertFalse($appointment->fresh()->can_endorse);
        $this->get(route('about'))->assertSee('Approved fixture')->assertDontSee('Private appointment notes')->assertDontSee($officer->email);
        $appointment->update(['ended_at'=>today()->subDay()]);
        $this->get(route('about'))->assertDontSee('Approved fixture');
        $faq=\App\Models\Faq::create(['question'=>'Sample','answer'=>'Example','category'=>'membership','sort_order'=>100]);
        $answer='<table><tbody><tr><td>Safe</td></tr></tbody></table><img src="/media/files/42" alt="Example" onerror="bad"><img src="https://example.invalid/a" alt="External">';
        $this->post(route('admin.cms.faqs.update',$faq),['answer'=>$answer,'category'=>'membership','question'=>'Edited'])->assertRedirect();
        $this->assertStringContainsString('alt="Example"',$faq->fresh()->answer);
        $this->assertStringNotContainsString('onerror',$faq->fresh()->answer);
        $this->assertStringNotContainsString('External',$faq->fresh()->answer);
        $this->assertStringContainsString('<td>Safe</td>',$faq->fresh()->answer);
        $this->post(route('admin.cms.change',['faqs',$faq,'archive']))->assertRedirect();
        $this->post(route('admin.cms.faqs.toggle',$faq))->assertStatus(409);
        $this->post(route('admin.cms.change',['faqs',$faq,'reopen']))->assertRedirect();
        $this->assertFalse($faq->fresh()->is_published);
    }

    public function test_rejected_technical_content_and_referenced_photo_cannot_be_released_or_removed(): void
    {
        $this->seed(ProductionSeeder::class);
        Storage::fake('private');
        $user=User::factory()->create(['email_verified_at'=>now()])->assignRole('public_relations_officer');
        $reviewer=User::factory()->create(['email_verified_at'=>now()])->assignRole('training_officer');
        $this->actingAs($user)->post(route('admin.cms.media.store'),['title'=>'Cover','alt_text'=>'Fixture',
            'image'=>UploadedFile::fake()->image('example.jpg'),'additional'=>[UploadedFile::fake()->image('next.png')],
            'is_published'=>1,'clearance'=>'Synthetic'])->assertSessionHasNoErrors();
        $photo=MediaItem::whereTitle('Cover')->where('is_published',true)->firstOrFail();
        $this->assertSame(2,MediaItem::whereTitle('Cover')->count());
        $this->post(route('admin.cms.pages.store'),['title'=>'Reference','status'=>'published','body'=>'<img src="/media/files/'.$photo->id.'" alt="Fixture">'])->assertRedirect();
        $this->post(route('admin.cms.media.change',$photo),['operation'=>'archive'])->assertStatus(409);
        $category=ResourceCategory::create(['name'=>'Testing','slug'=>'testing']);
        $this->post(route('admin.resources.store'),['title'=>'Test publication','resource_category_id'=>$category->id,
            'resource_type'=>'article','access_level'=>'public','is_safety_critical'=>1])->assertSessionHasNoErrors();
        $item=TechnicalResource::whereTitle('Test publication')->firstOrFail();
        $this->actingAs($reviewer)->post(route('admin.resources.decide',[$item,'reject']),['version'=>1,'comment'=>'Fixture rejection'])->assertRedirect();
        $this->assertSame('rejected',$item->fresh()->review_status);
        $this->post(route('admin.resources.approve',$item),['version'=>1,'checks'=>ResourceReviewController::CHECKS])->assertStatus(409);
        $this->actingAs($user)->post(route('admin.resources.decide',[$item,'archive']),['version'=>1])->assertRedirect();
        $this->assertSame('archived',$item->fresh()->review_status);
        $this->get(route('resources.show',$item->slug))->assertNotFound();
    }

    public function test_scheduled_campaign_and_page_menu_disappear_when_due(): void
    {
        $this->seed(ProductionSeeder::class);
        $this->actingAs(User::factory()->create(['email_verified_at'=>now()])->assignRole('public_relations_officer'));
        $page=Page::create(['title'=>'Transient','slug'=>'transient','body'=>'Example','status'=>'published','expires_at'=>now()->addHour()]);
        $this->post(route('admin.cms.layout.save'),[
            'mode'=>'live','order'=>range(0,16),'visible'=>[0,9,10,11,12,13,14,15,16],
            'banners'=>[['headline'=>'Campaign one','end'=>now('Africa/Lagos')->addHour()->format('Y-m-d\TH:i')],['headline'=>'Campaign two']],
            'links'=>[1=>['location'=>'mobile','visibility'=>'signed','label'=>'Transient link','target'=>'page:'.$page->id,'order'=>1,'enabled'=>1]],
        ])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertSee('Transient link')->assertSee('Campaign one')->assertDontSee('Campaign two');
        $this->travel(61)->minutes();
        $this->get(route('home'))->assertOk()->assertDontSee('Transient link')->assertSee('Campaign two');
    }

    public function test_assignment_approval_expiry_and_bulk_controls(): void
    {
        $this->seed(ProductionSeeder::class);
        [$editor,$reviewer] = User::factory()->count(2)->create(['email_verified_at'=>now()])
            ->each(fn ($user) => $user->assignRole('public_relations_officer'));
        $this->actingAs($editor);
        $page = Page::create(['title'=>'Expiry example','slug'=>'expiry-example','body'=>'Private example','status'=>'draft','created_by'=>$editor->id]);
        $change = fn ($action) => route('admin.cms.change',['pages',$page,$action]);
        $this->get(route('admin.cms.history',['pages',$page]))->assertOk()->assertSee($reviewer->name);
        $this->post($change('settings'),['template'=>'reading','expires_at'=>now('Africa/Lagos')->addHour()->format('Y-m-d\TH:i'),'reviewer_id'=>$reviewer->id])->assertSessionHasNoErrors();
        $this->post($change('submit'))->assertRedirect();
        $this->post($change('approve'))->assertForbidden();
        $this->post(route('admin.cms.pages.publish',$page))->assertStatus(409);
        $this->actingAs($reviewer)->get(route('admin.cms.index',['mine'=>1]))->assertOk()->assertSee('Expiry example');
        $this->post($change('approve'))->assertRedirect();
        $this->post(route('admin.cms.pages.publish',$page))->assertRedirect();
        $this->get(route('page.show',$page->slug))->assertOk()->assertSee('max-w-2xl');
        $this->travel(65)->minutes();
        $this->get(route('page.show',$page->slug))->assertNotFound();
        $this->post(route('admin.cms.bulk','pages'),['action'=>'archive','ids'=>[$page->id]])->assertRedirect();
        $this->assertSame('archived',$page->fresh()->status);
    }

    public function test_controlled_layout_and_menu_validation(): void
    {
        $this->seed(ProductionSeeder::class);
        $this->actingAs(User::factory()->create(['email_verified_at' => now()])->assignRole('public_relations_officer'));
        $this->get(route('admin.cms.layout'))->assertOk();
        $save = route('admin.cms.layout.save');
        $data = ['headline' => 'Preview title', 'mode' => 'draft', 'visible' => [0, 2], 'order' => [3, 1, 2]];
        $this->post($save, $data)->assertSessionHasNoErrors();
        $this->get(route('home'))->assertDontSee('Preview title');
        $this->get(route('admin.cms.layout.preview'))->assertOk()->assertSeeInOrder(['Seven Core', 'Preview title']);
        $link = ['location' => 'header', 'label' => 'Custom nav', 'target' => 'javascript:alert(1)', 'order' => 1, 'enabled' => 1];
        $this->post($save, ['links' => [1 => $link]] + $data)->assertSessionHasErrors('links');
        $link['target'] = 'about';
        $this->post($save, ['links' => [1 => ['parent' => 1] + $link]] + $data)->assertSessionHasErrors('links');
        $this->post($save, ['links' => [1 => $link], 'mode' => 'live'] + $data)->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertSee('Custom nav')->assertSee('Preview title');
        $this->post($save,['links'=>[1=>$link,2=>['label'=>'First entry','order'=>0]+$link],'mode'=>'live']+$data)->assertSessionHasNoErrors();
        $this->get(route('home'))->assertSeeInOrder(['First entry','Custom nav']);
        $window = ['start' => now('Africa/Lagos')->addHour()->format('Y-m-d\TH:i'),
            'end' => now('Africa/Lagos')->addHours(2)->format('Y-m-d\TH:i'),
            'primary' => 'Open directory', 'primary_route' => 'directory.index'];
        $this->post($save, ['mode' => 'live', 'hero' => $window] + $data)->assertSessionHasNoErrors();
        $this->get(route('home'))->assertDontSee('Preview title')->assertDontSee('Open directory');
        $this->travel(65)->minutes();
        $this->get(route('home'))->assertSee('Preview title')->assertSee('Open directory');
        $this->travel(60)->minutes();
        $this->get(route('home'))->assertDontSee('Preview title');
    }

    public function test_private_media_and_publication_controls(): void
    {
        $this->seed(ProductionSeeder::class);
        Storage::fake('private');
        $user = User::factory()->create(['email_verified_at' => now()])->assignRole('public_relations_officer');
        $this->actingAs($user);
        $this->post(route('admin.cms.albums'),['name'=>'Test album','published'=>1])->assertSessionHasNoErrors();
        $album=\Illuminate\Support\Facades\DB::table('gallery_albums')->value('id');
        $data = ['title' => 'Fixture', 'alt_text' => 'Equipment','gallery_album_id'=>$album,'clearance'=>'Synthetic fixture'];
        $fake = UploadedFile::fake();
        $this->post(route('admin.cms.media.store'), ['image' => $fake->create('bad.exe')] + $data)->assertSessionHasErrors('image');
        $this->post(route('admin.cms.media.store'), ['image' => $fake->image('image.png')] + $data)->assertSessionHasNoErrors();
        $item = MediaItem::whereTitle('Fixture')->firstOrFail();
        $file = route('media.file', $item);
        $change = route('admin.cms.media.change', $item);
        $this->get(route('admin.cms.media.index'))->assertOk();
        $this->get($file)->assertOk();
        auth()->logout();
        $this->get($file)->assertNotFound();
        $this->actingAs($user)->post($change, ['operation' => 'publish'])->assertRedirect();
        auth()->logout();
        $this->get($file)->assertOk();
        $this->get(route('gallery.index'))->assertOk()->assertSee('Test album');
        $this->get($file.'?width=360')->assertOk();
        $this->actingAs($user)->post($change, ['operation' => 'replace', 'image' => $fake->image('next.jpg')])->assertStatus(409);
        $this->post($change, ['operation' => 'archive'])->assertRedirect();
        $this->post($change, ['operation' => 'replace', 'image' => $fake->image('next.jpg')])->assertRedirect();
        $this->assertNotSame($item->file_path, $item->fresh()->file_path);
    }

    public function test_revision_specific_safety_review(): void
    {
        $this->seed(ProductionSeeder::class);
        $officer = User::factory()->create(['email_verified_at' => now()])->assignRole('public_relations_officer');
        $reviewer = User::factory()->create(['email_verified_at' => now()])->assignRole('training_officer');
        $this->actingAs($officer)->post(route('admin.resources.category'), ['name' => 'Fixture category'])->assertSessionHasNoErrors();
        $data = ['resource_category_id' => ResourceCategory::whereSlug('fixture-category')->firstOrFail()->id,
            'title' => 'Fixture item', 'resource_type' => 'checklist', 'access_level' => 'public', 'is_safety_critical' => 1];
        $this->post(route('admin.resources.store'), $data)->assertSessionHasNoErrors();
        $item = TechnicalResource::whereTitle('Fixture item')->firstOrFail();
        $this->get(route('admin.resources.index'))->assertOk();
        $this->get(route('admin.resources.review', $item))->assertOk();
        $approve = route('admin.resources.approve', $item);
        $op = fn ($action) => route('admin.resources.decide', [$item, $action]);
        $this->post($approve, ['version' => 1])->assertForbidden();
        $this->actingAs($reviewer)->post($op('correct'), ['version' => 1, 'comment' => 'Check sources'])->assertRedirect();
        $this->actingAs($officer)->post($op('edit'), $data + ['version' => 1, 'body' => 'Fixture text'])->assertRedirect();
        $this->assertSame(2, $item->fresh()->version);
        $this->post($op('submit'), ['version' => 2, 'reviewer' => $reviewer->id])->assertRedirect();
        $this->actingAs($reviewer)->post($approve, ['version' => 1])->assertStatus(409);
        $this->post($approve, ['version' => 2])->assertSessionHasErrors('checks');
        $this->post($approve, ['version' => 2, 'checks' => ResourceReviewController::CHECKS])->assertRedirect();
        $this->assertTrue($item->fresh()->isPublished());
        Notification::fake();
        $item->fresh()->update(['next_review' => now()->subDay()->toDateString()]);
        app(ReviewReminderService::class)->send();
        app(ReviewReminderService::class)->send();
        Notification::assertSentToTimes($reviewer, TechnicalReviewReminder::class, 1);
        Storage::fake('private');
        $pdf=UploadedFile::fake()->createWithContent('support.pdf',"%PDF-1.4\n%%EOF");
        $this->actingAs($officer)->post($op('edit'),$data+['version'=>2,'documents'=>[$pdf],'body'=>'Fixture text','tags'=>'fixture'])->assertSessionHasNoErrors();
        $item->refresh();
        $this->assertSame(3,$item->version);
        $this->assertCount(1,$item->attachments);
        $support=route('resources.download',[$item->slug,'support'=>0,'version'=>3]);
        $this->get($support)->assertDownload('support.pdf');
        $this->get(route('admin.resources.review',$item))->assertOk()->assertSee('Compare version');
        auth()->logout();
        $this->get($support)->assertForbidden();
        $this->assertFalse($item->fresh()->isPublished());
        auth()->logout();
        $this->get(route('resources.index', ['q' => 'Fixture item']))->assertDontSee(route('resources.show', $item->slug));
        $this->get(route('resources.show', $item->slug))->assertNotFound();
    }

    public function test_seo_aliases_sitemap_and_report_scope(): void
    {
        $this->seed(ProductionSeeder::class);
        $this->actingAs(User::factory()->create(['email_verified_at' => now()])->assignRole('public_relations_officer'));
        $data = ['title' => 'Sample page', 'body' => 'Description', 'status' => 'published'];
        $this->post(route('admin.cms.pages.store'), $data)->assertSessionHasNoErrors();
        $page = Page::whereSlug('sample-page')->firstOrFail();
        $this->post(route('admin.cms.change', ['pages', $page, 'seo']), ['meta_title'=>str_repeat('x',181)])->assertSessionHasErrors('meta_title');
        $this->post(route('admin.cms.change', ['pages', $page, 'seo']), ['meta_title' => 'Metadata example'])->assertRedirect();
        $this->get(route('page.show', 'sample-page'))->assertSee('Metadata example')->assertSee('noindex');
        $this->get(route('sitemap'))->assertDontSee('sample-page');
        $this->post(route('admin.cms.pages.update', $page), ['slug' => 'new-address'] + $data)->assertSessionHasNoErrors();
        $this->get(route('page.show', 'sample-page'))->assertStatus(301)->assertRedirect(route('page.show', 'new-address'));
        $this->post(route('admin.cms.pages.update', $page), ['slug' => 'sample-page'] + $data)->assertSessionHas('error');
        $this->post(route('admin.cms.defaults'),['description'=>'Site metadata'])->assertSessionHasNoErrors();
        $this->post(route('admin.cms.posts.store'),['category'=>'news']+$data)->assertSessionHasNoErrors();
        $post=\App\Models\Post::whereTitle('Sample page')->firstOrFail();
        $change=route('admin.cms.change',['posts',$post,'seo']);
        $this->post($change,['slug'=>'current-article','indexable'=>1])->assertSessionHasNoErrors();
        $this->get(route('news.show',$post->slug))->assertStatus(301);
        $this->get(route('news.show','current-article'))->assertOk()->assertSee('application/ld+json');
        $this->post($change,['slug'=>$post->slug])->assertSessionHasErrors('slug');
        $query = ['type' => 'pages', 'q' => 'Sample page', 'status' => 'published'];
        $this->get(route('admin.cms.report', $query))->assertOk()->assertSee('1 matching records')->assertViewHas('counts',fn ($counts)=>$counts->sum('total')===1);
        $csv = $this->get(route('admin.cms.report', $query + ['csv' => 1]))->streamedContent();
        $this->assertStringContainsString('Sample page', $csv);
        $this->assertStringNotContainsString('Privacy Policy', $csv);
    }

    public function test_announcement_audience_and_time_windows(): void
    {
        $this->seed(ProductionSeeder::class);
        $this->actingAs(User::factory()->create(['email_verified_at' => now()])->assignRole('public_relations_officer'));
        Storage::fake('private');
        foreach (['public', 'executives', 'members', 'applicants'] as $target) {
            $this->post(route('admin.cms.announcements.store'), [
                'attachment'=>UploadedFile::fake()->createWithContent('notice.pdf',"%PDF-1.4\n%%EOF"),
                'title' => 'Notice-'.$target, 'audience' => $target, 'body' => 'Message',
                'expires_at' => now()->addDay()->timezone('Africa/Lagos')->format('Y-m-d\TH:i'),
            ])->assertSessionHasNoErrors();
        }
        $file=fn ($audience)=>route('notice.file',\App\Models\Announcement::whereTitle('Notice-'.$audience)->firstOrFail()->id);
        $this->get(route('admin.cms.index'))->assertOk()->assertSee('Edit announcements');
        $this->get($file('public'))->assertOk();
        $this->get($file('executives'))->assertNotFound();
        $this->get(route('home'))->assertSee('Notice-public')->assertDontSee('Notice-executives')->assertDontSee('Notice-members');
        $this->actingAs(User::factory()->create(['email_verified_at' => now()])->assignRole('applicant'))
            ->get(route('member.dashboard'))->assertSee('Notice-applicants')->assertDontSee('Notice-members')->assertDontSee('Notice-executives');
        $this->travel(2)->days();
        $this->get($file('public'))->assertNotFound();
        $this->get(route('home'))->assertDontSee('Notice-public');
    }

    public function test_separate_cms_permissions_do_not_grant_editorial_or_private_access(): void
    {
        $this->seed(ProductionSeeder::class);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo(['admin.access', 'cms.dashboard.view']);
        $this->actingAs($user)->get(route('admin.cms.overview'))->assertOk()->assertDontSee('Create or edit content');
        $this->get(route('admin.cms.index'))->assertForbidden();
        $this->get(route('admin.cms.media.index'))->assertForbidden();
        $this->get(route('admin.cms.layout'))->assertForbidden();
        $user->givePermissionTo(['cms.media.manage', 'cms.layout.manage']);
        $this->get(route('admin.cms.media.index'))->assertOk();
        $this->get(route('admin.cms.layout'))->assertOk();
        $this->post(route('admin.cms.layout.save'), ['mode' => 'live', 'visible' => [0], 'order' => [1]])->assertForbidden();
        $this->get(route('admin.resources.index'))->assertForbidden();
        $user->givePermissionTo('resources.approve_safety');
        $this->get(route('admin.resources.index'))->assertOk()->assertDontSee('Add Technical Resource');
        $this->post(route('admin.resources.store'))->assertForbidden();
        $this->post(route('admin.resources.category'), ['name' => 'Unauthorized'])->assertForbidden();
    }

    public function test_technical_policy_requires_both_grants_and_has_no_mandatory_interval(): void
    {
        $this->seed(ProductionSeeder::class);
        $user = User::factory()->create(['email_verified_at' => now()])->assignRole('training_officer');
        $route = route('admin.resources.policy');
        $this->actingAs($user)->post($route)->assertForbidden();
        $user->givePermissionTo('settings.manage');
        $this->get(route('admin.resources.index'))->assertOk()->assertSee('Review checklist and reminder settings');
        $this->post($route, ['lead' => 1, 'checklist' => "First\nFirst"])->assertSessionHasErrors('checks.0');
        $this->post($route, ['lead' => 1, 'checklist' => "First\nSecond"])->assertSessionHasNoErrors();
        $this->assertSame(['First', 'Second'], SystemSetting::getValue('review_checklist'));
        $this->assertSame([], SystemSetting::getValue('review_intervals'));
    }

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
        $other=User::factory()->create(['email_verified_at'=>now()]);
        $other->givePermissionTo('admin.access');
        $this->actingAs($other)->get(route('admin.cms.pages.preview',$page))->assertForbidden();
        $this->actingAs($user)->post(route('admin.cms.pages.publish', $page))->assertForbidden();
        $this->post(route('admin.cms.announcements.store'), $data)->assertForbidden();
        $change = fn ($action) => route('admin.cms.change', ['pages', $page, $action]);
        $this->post($change('approve'))->assertForbidden();
        $user->givePermissionTo('cms.publish');
        $this->post($change('correct'), ['comment' => 'Check wording'])->assertRedirect();
        $this->post($change('submit'))->assertRedirect();
        $this->post($change('approve'))->assertRedirect();
        $this->post($change('schedule'), ['date' => now()->addHour()->timezone('Africa/Lagos')->format('Y-m-d\TH:i')])->assertRedirect();
        $service = app(ContentRevisionService::class);
        $service->publishDue();
        $this->get(route('page.show', $page->slug))->assertNotFound();
        $this->travel(61)->minutes();
        $service->publishDue();
        $service->publishDue();
        $this->assertSame('published', $page->fresh()->status);
        $this->get(route('admin.cms.history', ['pages', $page]))->assertOk()->assertSee('Check wording');
        $this->assertSame(6, $service->history('pages', $page->id)->count());
        $this->post($change('restore'), ['version' => 1])->assertRedirect();
        $this->assertSame('draft', $page->fresh()->status);
        $this->assertNull($page->fresh()->approved_by);
    }

    public function test_03b_bugfixes_news_author_filter_hero_empty_fallback_announcement_eager_load_and_array_revision_rendering(): void
    {
        $this->seed(ProductionSeeder::class);

        // 1. News author filter returns only matching author's published posts
        $authorA = User::factory()->create(['name' => 'Engr. Terlumun Solar', 'email_verified_at' => now()]);
        $authorB = User::factory()->create(['name' => 'Dr. Ene Renewable', 'email_verified_at' => now()]);

        Post::create([
            'title' => 'Solar Inverter Safety Brief', 'slug' => 'solar-inverter-safety-brief',
            'category' => 'news', 'body' => '<p>Body A</p>', 'status' => 'published',
            'published_at' => now()->subHour(), 'author_id' => $authorA->id,
        ]);
        Post::create([
            'title' => 'Battery Recycling Update', 'slug' => 'battery-recycling-update',
            'category' => 'news', 'body' => '<p>Body B</p>', 'status' => 'published',
            'published_at' => now()->subHour(), 'author_id' => $authorB->id,
        ]);

        $this->get(route('news.index', ['author' => 'Terlumun']))
            ->assertOk()
            ->assertSee('Solar Inverter Safety Brief')
            ->assertDontSee('Battery Recycling Update');

        // 2. Empty hero button strings / routes in saved site layout fall back cleanly instead of blank/crashing
        SystemSetting::setValue('site_layout_live', [
            'sections' => [0],
            'menus' => [],
            'headline' => '',
            'hero' => [
                'primary' => '',
                'secondary' => '',
                'primary_route' => '',
                'secondary_route' => '',
                'support' => '',
            ],
            'banners' => [],
        ], 'cms', 'json', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Become a Member')
            ->assertSee('Verify a Member');

        // 3. Announcement::visibleTo() eager-loads member.category without triggering LazyLoadingViolationException
        $memberUser = User::factory()->create(['email_verified_at' => now()]);
        $memberUser->assignRole('member');
        $pro = \App\Models\MembershipCategory::where('code', 'PRO')->firstOrFail();
        $app = app(\App\Services\Workflow\ApplicationWorkflowService::class)->startApplication($memberUser, $pro, 'individual');
        \App\Models\Member::create([
            'user_id' => $memberUser->id,
            'application_id' => $app->id,
            'membership_category_id' => $pro->id,
            'registration_number' => 'ABSID/PRO/2026/000777',
            'applicant_type' => 'individual',
            'display_name' => $memberUser->name,
            'status' => \App\Enums\MembershipStatus::Active,
            'registered_at' => now(),
        ]);

        Storage::fake('private');
        Storage::disk('private')->put('notice-files/11111111-1111-1111-1111-111111111111.pdf', '%PDF-1.4 notice');
        $notice = Announcement::create([
            'title' => 'PRO Members Technical Directive',
            'body' => 'Important PRO notice.',
            'audience' => 'PRO',
            'is_published' => true,
            'published_at' => now()->subMinute(),
        ]);
        $notice->attachment = 'notice-files/11111111-1111-1111-1111-111111111111.pdf';
        $notice->save();

        // Fresh un-loaded User instance must NOT throw LazyLoadingViolationException
        $freshMemberUser = User::findOrFail($memberUser->id);
        $this->actingAs($freshMemberUser)
            ->get(route('notice.file', $notice->id))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        // 4. Revision history renders non-scalar/array JSON attributes without htmlspecialchars TypeError
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->assignRole('super_admin');
        $page = Page::where('slug', 'privacy-policy')->firstOrFail();
        DB::table('content_revisions')->insert([
            'kind' => 'pages',
            'item_id' => $page->id,
            'version' => 999,
            'actor_id' => $admin->id,
            'action' => 'test_array_field',
            'comment' => 'Nested metadata check',
            'before' => json_encode(['meta' => ['nested' => true]]),
            'after' => json_encode(['meta' => ['nested' => false]]),
            'created_at' => now(),
        ]);
        $this->actingAs($admin)->get(route('admin.cms.history', ['pages', $page]))
            ->assertOk()
            ->assertSee('Nested metadata check');
    }
}
