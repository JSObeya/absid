<?php

namespace Tests\Feature\Operations;

use App\Models\MediaItem;
use App\Models\Post;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostFeaturedImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_upload_featured_cover_image_when_creating_published_post(): void
    {
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);

        $pro = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('public_relations_officer');

        $file = UploadedFile::fake()->image('solar-training-cover.jpg', 800, 450);

        $this->actingAs($pro)->post(route('admin.cms.posts.store'), [
            'title' => 'Benue Solar Field Workshop Photo Report',
            'category' => 'news',
            'status' => 'published',
            'excerpt' => 'Highlights from the field workshop.',
            'body' => '<p>Verified members participated in hands-on earthing checks.</p>',
            'featured_image_file' => $file,
            'featured_image_alt' => 'Installers inspecting DC isolator wiring',
        ])->assertRedirect()->assertSessionHas('success');

        $post = Post::where('title', 'Benue Solar Field Workshop Photo Report')->firstOrFail();
        $mediaId = $post->featuredMediaId();
        $this->assertNotNull($mediaId);
        $this->assertSame('/media/files/'.$mediaId, $post->featured_image);
        $this->assertSame('Installers inspecting DC isolator wiring', $post->featured_image_alt);
        $this->assertFalse($post->featuredImageIsIllustrative());

        $media = MediaItem::findOrFail($mediaId);
        $this->assertTrue($media->is_published);
        $this->assertFalse($media->is_illustrative);

        // Public visitor can view the image and the post without an "Illustrative" label
        auth()->logout();
        $this->get($post->featuredImageUrl())->assertOk();
        $this->get(route('news.show', $post->slug))
            ->assertOk()
            ->assertSee($post->featuredImageUrl())
            ->assertSee('Installers inspecting DC isolator wiring')
            ->assertDontSee('Illustrative renewable-energy graphic');
    }

    public function test_draft_post_cover_image_stays_private_until_post_is_published(): void
    {
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);

        $pro = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('public_relations_officer');

        $file = UploadedFile::fake()->image('draft-cover.png', 640, 360);

        $this->actingAs($pro)->post(route('admin.cms.posts.store'), [
            'title' => 'Upcoming Technical Circular Draft',
            'category' => 'announcement',
            'status' => 'draft',
            'excerpt' => 'Draft circular awaiting review.',
            'body' => '<p>Draft text for review.</p>',
            'featured_image_file' => $file,
            'featured_image_illustrative' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $post = Post::where('title', 'Upcoming Technical Circular Draft')->firstOrFail();
        $media = MediaItem::findOrFail($post->featuredMediaId());
        $this->assertFalse($media->is_published);
        $this->assertTrue($post->featuredImageIsIllustrative());

        // Admin can preview it
        $this->actingAs($pro)->get($post->featuredImageUrl())->assertOk();

        // Guest cannot access unpublished draft cover image
        auth()->logout();
        $this->get($post->featuredImageUrl())->assertNotFound();

        // Publishing the post automatically publishes its cover image
        $this->actingAs($pro)->post(route('admin.cms.posts.publish', $post))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue($media->fresh()->is_published);

        auth()->logout();
        $this->get($post->featuredImageUrl())->assertOk();
    }

    public function test_admin_can_assign_media_library_cover_and_remove_it_cleanly(): void
    {
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);

        $pro = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('public_relations_officer');

        // Upload a published photo to the media library first
        $libraryFile = UploadedFile::fake()->image('library-photo.jpg', 900, 600);
        $this->actingAs($pro)->post(route('admin.cms.media.store'), [
            'title' => 'Makurdi Rooftop Array',
            'alt_text' => 'Solar panels mounted on a commercial roof in Makurdi',
            'clearance' => 'Official ABSID photograph',
            'is_published' => '1',
            'image' => $libraryFile,
        ])->assertRedirect();

        $media = MediaItem::where('title', 'Makurdi Rooftop Array')->firstOrFail();

        $post = Post::create([
            'title' => 'Commercial Rooftop Guidelines',
            'slug' => 'commercial-rooftop-guidelines-test',
            'category' => 'industry_update',
            'excerpt' => 'Updated commercial rooftop mounting practices.',
            'body' => '<p>Wind-load and rail spacing checks.</p>',
            'status' => 'published',
            'published_at' => now(),
            'author_id' => $pro->id,
            'approved_by' => $pro->id,
        ]);

        // Assign Media Library photo to the post
        $this->actingAs($pro)->post(route('admin.cms.posts.update', $post), [
            'title' => $post->title,
            'category' => $post->category,
            'status' => 'published',
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'featured_media_id' => $media->id,
        ])->assertRedirect()->assertSessionHas('success');

        $post->refresh();
        $this->assertSame('/media/files/'.$media->id, $post->featured_image);
        $this->assertSame('Solar panels mounted on a commercial roof in Makurdi', $post->featured_image_alt);

        // Referenced media item cannot be archived while attached to the post
        $this->actingAs($pro)->post(route('admin.cms.media.change', $media), [
            'operation' => 'archive',
        ])->assertStatus(409);

        // Removing the cover image works even if featured_media_id is still posted by the pre-selected dropdown
        $this->actingAs($pro)->post(route('admin.cms.posts.update', $post), [
            'title' => $post->title,
            'category' => $post->category,
            'status' => 'published',
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'featured_media_id' => $media->id,
            'remove_featured_image' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $post->refresh();
        $this->assertNull($post->featured_image);
        $this->assertNull($post->featured_image_alt);

        // Once detached, the media item can be archived normally
        $this->actingAs($pro)->post(route('admin.cms.media.change', $media), [
            'operation' => 'archive',
        ])->assertRedirect()->assertSessionHas('success');
    }

    public function test_non_image_upload_is_rejected_for_post_featured_image(): void
    {
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);

        $pro = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('public_relations_officer');

        $pdf = UploadedFile::fake()->create('not-an-image.pdf', 100, 'application/pdf');

        $this->actingAs($pro)->post(route('admin.cms.posts.store'), [
            'title' => 'Invalid Cover Test',
            'category' => 'news',
            'status' => 'draft',
            'body' => '<p>Body content.</p>',
            'featured_image_file' => $pdf,
        ])->assertSessionHasErrors('featured_image_file');
    }
}
