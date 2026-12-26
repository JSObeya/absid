<?php

namespace Tests\Feature\Membership;

use App\Models\DocumentTemplate;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentTemplatePreviewAndUploadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_preview_sample_pdfs_for_unapproved_certificate_and_id_card_templates(): void
    {
        $this->seed(ProductionSeeder::class);

        $admin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');

        $templates = DocumentTemplate::whereIn('type', ['certificate', 'id_card', 'id_card_business'])->get();
        $this->assertCount(3, $templates);

        foreach ($templates as $tpl) {
            $this->assertFalse($tpl->is_approved);

            $response = $this->actingAs($admin)->get(route('admin.certificates.templates.preview', $tpl));
            $response->assertOk();
            $this->assertStringContainsString('application/pdf', (string) $response->headers->get('Content-Type'));
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }

    public function test_admin_can_upload_custom_certificate_and_id_card_artwork_and_preview_before_approval(): void
    {
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);

        $admin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');

        $certTemplate = DocumentTemplate::where('type', 'certificate')->firstOrFail();
        $certTemplate->update(['is_approved' => true]);

        $certBg = UploadedFile::fake()->image('custom-cert-bg.png', 1200, 848);

        $this->actingAs($admin)->post(route('admin.certificates.templates.upload', $certTemplate), [
            'name' => 'ABSID Custom Gold Certificate',
            'background_image' => $certBg,
            'hide_default_frame' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $certTemplate->refresh();
        $this->assertSame('ABSID Custom Gold Certificate', $certTemplate->name);
        $this->assertSame(2, $certTemplate->version);
        $this->assertFalse($certTemplate->is_approved);
        $this->assertNotEmpty($certTemplate->config['background_path'] ?? null);
        $this->assertTrue(Storage::disk('private')->exists($certTemplate->config['background_path']));

        // Sample PDF preview renders cleanly with custom artwork
        $preview = $this->actingAs($admin)->get(route('admin.certificates.templates.preview', $certTemplate));
        $preview->assertOk();
        $this->assertStringStartsWith('%PDF-', $preview->getContent());

        // Revert to default design works cleanly
        $this->actingAs($admin)->post(route('admin.certificates.templates.upload', $certTemplate), [
            'remove_background' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $certTemplate->refresh();
        $this->assertArrayNotHasKey('background_path', $certTemplate->config ?? []);

        // Upload custom front & back artwork on Individual ID Card template
        $idTemplate = DocumentTemplate::where('type', 'id_card')->firstOrFail();
        $front = UploadedFile::fake()->image('id-front.jpg', 1011, 638);
        $back = UploadedFile::fake()->image('id-back.jpg', 1011, 638);

        $this->actingAs($admin)->post(route('admin.certificates.templates.upload', $idTemplate), [
            'front_image' => $front,
            'back_image' => $back,
            'hide_default_header' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $idTemplate->refresh();
        $this->assertTrue(Storage::disk('private')->exists($idTemplate->config['front_background_path']));
        $this->assertTrue(Storage::disk('private')->exists($idTemplate->config['back_background_path']));
        $this->assertTrue((bool) ($idTemplate->config['hide_default_header'] ?? false));

        $idPreview = $this->actingAs($admin)->get(route('admin.certificates.templates.preview', $idTemplate));
        $idPreview->assertOk();
        $this->assertStringStartsWith('%PDF-', $idPreview->getContent());
    }

    public function test_admin_can_create_new_custom_template_version_and_unauthorized_users_are_blocked(): void
    {
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);

        $admin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');
        $applicant = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('applicant');

        $front = UploadedFile::fake()->image('biz-id-v2.png', 1011, 638);

        $this->actingAs($admin)->post(route('admin.certificates.templates.store'), [
            'type' => 'id_card_business',
            'name' => 'ABSID Business Card 2027 Edition',
            'front_image' => $front,
            'hide_default_header' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $newTemplate = DocumentTemplate::where('name', 'ABSID Business Card 2027 Edition')->firstOrFail();
        $this->assertSame(2, $newTemplate->version);
        $this->assertFalse($newTemplate->is_approved);

        // Unauthorized applicant cannot preview or upload templates
        $this->actingAs($applicant)->get(route('admin.certificates.templates.preview', $newTemplate))->assertForbidden();
        $this->actingAs($applicant)->post(route('admin.certificates.templates.store'), [
            'type' => 'certificate',
            'name' => 'Unauthorized',
        ])->assertForbidden();
    }
}
