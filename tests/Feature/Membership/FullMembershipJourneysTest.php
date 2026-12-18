<?php

namespace Tests\Feature\Membership;

use App\Enums\ApplicationStatus;
use App\Enums\InvoiceType;
use App\Enums\MembershipStatus;
use App\Models\Application;
use App\Models\AuthorizedSignatory;
use App\Models\DocumentTemplate;
use App\Models\ExecutiveAppointment;
use App\Models\MembershipCategory;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullMembershipJourneysTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Notification::fake();
        Storage::fake('private');
        $this->seed(ProductionSeeder::class);

        // Approve official templates & signatory so end-to-end certificate + ID generation executes
        DocumentTemplate::query()->update(['is_approved' => true, 'approved_at' => now()]);
        AuthorizedSignatory::create([
            'name' => 'Engr. Test Signatory',
            'title' => 'General Secretary',
            'is_approved' => true,
            'is_active' => true,
        ]);
    }

    private function makeOfficer(string $role, ?string $execTitle = null): User
    {
        $user = User::factory()->create(['email_verified_at' => now(), 'is_active' => true]);
        $user->assignRole($role);
        if ($execTitle) {
            ExecutiveAppointment::create([
                'user_id' => $user->id,
                'title' => $execTitle,
                'is_active' => true,
                'can_endorse' => true,
                'appointed_at' => now()->subMonths(2),
            ]);
        }

        return $user;
    }

    private function runStandard23StepJourney(string $categoryCode, int $expectedAppFeeKobo, string $applicantName): void
    {
        $genSec = $this->makeOfficer('general_secretary');
        $exec1 = $this->makeOfficer('executive_council', 'Vice President');
        $exec2 = $this->makeOfficer('executive_council', 'Treasurer');

        // 1-2. Applicant creates account & verifies email
        $applicant = User::factory()->create([
            'name' => $applicantName,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);
        $applicant->assignRole('applicant');

        // 3-4. Applicant selects category -> generates exact official application fee invoice
        $category = MembershipCategory::where('code', $categoryCode)->firstOrFail();
        $this->actingAs($applicant)->post(route('member.application.start'), [
            'membership_category_id' => $category->id,
            'applicant_type' => 'individual',
        ])->assertRedirect(route('member.invoices.index'));

        $app = Application::where('user_id', $applicant->id)->firstOrFail();
        $appInvoice = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();
        $this->assertSame($expectedAppFeeKobo, $appInvoice->amount_kobo);

        // 5-6. Applicant completes sandbox online payment -> verified
        $checkout = $this->actingAs($applicant)->post(route('payments.online', $appInvoice), ['provider' => 'paystack']);
        $checkout->assertRedirect();
        $paymentRef = basename((string) $checkout->headers->get('Location'));
        $this->actingAs($applicant)->post(route('payments.sandbox.complete', $paymentRef), ['outcome' => 'success'])
            ->assertRedirect(route('member.dashboard'));
        $this->assertSame(ApplicationStatus::AwaitingOfficialForm, $app->fresh()->status);

        // 7. General Secretary issues official application form
        $this->actingAs($genSec)->post(route('admin.applications.issue-form', $app))->assertRedirect();
        $this->assertSame(ApplicationStatus::Draft, $app->fresh()->status);

        // 8-10. Applicant completes form, uploads private supporting document & submits
        $this->actingAs($applicant)->post(route('member.application.draft', $app), [
            'applicant_type' => 'individual',
            'full_name' => $applicantName,
            'phone' => '+2348011223344',
            'email' => $applicant->email,
            'state' => 'Benue',
            'lga' => 'Makurdi',
            'address' => 'Plot 12 Solar Way, Makurdi',
            'occupation' => 'Solar Engineer',
            'specialization_summary' => 'Commercial Solar PV & Battery Storage',
        ])->assertRedirect();

        $this->actingAs($applicant)->post(route('member.application.documents.upload', $app), [
            'document_type' => 'training_certificate',
            'document' => UploadedFile::fake()->create('solar-cert.pdf', 100, 'application/pdf'),
        ])->assertSessionHasNoErrors();

        $this->actingAs($applicant)->post(route('member.application.submit', $app), [
            'declaration_accepted' => '1',
            'good_character_declared' => '1',
            'rules_accepted' => '1',
            'privacy_acknowledged' => '1',
            'declaration_signed_name' => $applicantName,
        ])->assertRedirect(route('member.dashboard'));
        $this->assertSame(ApplicationStatus::Submitted, $app->fresh()->status);

        // 11. Preliminary screening cleared
        $this->actingAs($genSec)->post(route('admin.applications.screen', $app), [
            'outcome' => 'cleared',
            'internal_notes' => 'Documents verified.',
        ])->assertRedirect();
        $this->assertSame(ApplicationStatus::AwaitingExecutiveEndorsements, $app->fresh()->status);

        // 12-13. First & second distinct executive endorsements
        $this->actingAs($exec1)->post(route('admin.applications.endorse', $app), [
            'decision' => 'endorsed',
            'endorsement_method' => 'electronic',
            'comments' => 'Endorsed by Exec 1.',
        ])->assertRedirect();
        $this->assertSame(ApplicationStatus::PartiallyEndorsed, $app->fresh()->status);

        $this->actingAs($exec2)->post(route('admin.applications.endorse', $app), [
            'decision' => 'endorsed',
            'endorsement_method' => 'electronic',
            'comments' => 'Endorsed by Exec 2.',
        ])->assertRedirect();
        $this->assertSame(ApplicationStatus::AwaitingExecutiveCouncilDecision, $app->fresh()->status);

        // 14-15. Executive Council formally approves -> ₦10,000 Registration Fee Invoice created
        $this->actingAs($genSec)->post(route('admin.applications.council-decision', $app), [
            'decision' => 'approved',
            'meeting_reference' => 'EXCO-2026-'.$categoryCode,
            'meeting_date' => now()->toDateString(),
            'summary' => 'Approved by Executive Council.',
        ])->assertRedirect();

        $app->refresh();
        $this->assertSame(ApplicationStatus::AwaitingRegistrationFee, $app->status);
        $regInvoice = $app->invoices()->where('invoice_type', InvoiceType::RegistrationFee->value)->firstOrFail();
        $this->assertSame(1000000, $regInvoice->amount_kobo);

        // 16-21. Registration fee paid & verified -> unique Reg No., Active Member, Certificate & ID Card generated
        $regCheckout = $this->actingAs($applicant)->post(route('payments.online', $regInvoice), ['provider' => 'paystack']);
        $regPayRef = basename((string) $regCheckout->headers->get('Location'));
        $this->actingAs($applicant)->post(route('payments.sandbox.complete', $regPayRef), ['outcome' => 'success'])
            ->assertRedirect(route('member.dashboard'));

        $member = $applicant->fresh()->member()->with(['activeCertificate', 'activeIdCard'])->firstOrFail();
        $this->assertSame(MembershipStatus::Active, $member->status);
        $this->assertMatchesRegularExpression('/^ABSID\/'.$categoryCode.'\/\d{4}\/\d{6}$/', $member->registration_number);
        $this->assertNotNull($member->activeCertificate);
        $this->assertNotNull($member->activeIdCard);

        // 22. Member downloads certificate PDF, previews PDF, downloads ID card PDF & SVG image
        $this->actingAs($applicant->fresh())->get(route('member.certificates.download', $member->activeCertificate))->assertOk();
        $this->actingAs($applicant->fresh())->get(route('member.certificates.preview', $member->activeCertificate))->assertOk();
        $this->actingAs($applicant->fresh())->get(route('member.id-cards.download', $member->activeIdCard))->assertOk();
        $this->actingAs($applicant->fresh())->get(route('member.id-cards.image', $member->activeIdCard))
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');

        // 23. Public verification confirms valid membership without leaking PII
        $this->get(route('verify.token', $member->activeCertificate->verification_token))
            ->assertOk()
            ->assertSee($applicantName)
            ->assertSee($member->registration_number)
            ->assertSee('Valid')
            ->assertDontSee($applicant->email);
    }

    public function test_complete_23_step_professional_membership_journey(): void
    {
        $this->runStandard23StepJourney('PRO', 200000, 'Engr. Terhemba Agber');
    }

    public function test_complete_23_step_associate_membership_journey(): void
    {
        $this->runStandard23StepJourney('ASS', 300000, 'Dr. Ene Oche');
    }

    public function test_complete_honorary_membership_journey_with_general_body_conferral(): void
    {
        $genSec = $this->makeOfficer('general_secretary');
        $exec1 = $this->makeOfficer('executive_council', 'President');
        $exec2 = $this->makeOfficer('executive_council', 'Vice President');
        $nominee = User::factory()->create(['name' => 'Chief Prof. Orkaa Solar', 'email_verified_at' => now(), 'is_active' => true]);

        // Controlled Honorary nomination -> ₦5,000 application fee
        $this->actingAs($genSec)->post(route('admin.honorary.store'), [
            'nominee_user_id' => $nominee->id,
            'citation' => 'Lifetime leadership advancing rural solar electrification across Benue State.',
            'service_justification' => 'Mentored hundreds of solar installers and supported technical standards.',
        ])->assertRedirect();

        $app = Application::where('user_id', $nominee->id)->firstOrFail();
        $appInv = $app->invoices()->where('invoice_type', InvoiceType::ApplicationFee->value)->firstOrFail();
        $this->assertSame(500000, $appInv->amount_kobo);

        // Pay ₦5,000 app fee -> issue form -> draft -> submit -> screen -> 2 endorsements
        $res = $this->actingAs($nominee)->post(route('payments.online', $appInv), ['provider' => 'paystack']);
        $this->actingAs($nominee)->post(route('payments.sandbox.complete', basename((string) $res->headers->get('Location'))), ['outcome' => 'success']);

        $this->actingAs($genSec)->post(route('admin.applications.issue-form', $app));
        $this->actingAs($nominee)->post(route('member.application.draft', $app), [
            'full_name' => $nominee->name, 'phone' => '+2348099001122', 'email' => $nominee->email,
            'state' => 'Benue', 'address' => 'Gboko, Benue State',
        ]);
        $this->actingAs($nominee)->post(route('member.application.submit', $app), [
            'declaration_accepted' => '1', 'good_character_declared' => '1',
            'rules_accepted' => '1', 'privacy_acknowledged' => '1', 'declaration_signed_name' => $nominee->name,
        ]);
        $this->actingAs($genSec)->post(route('admin.applications.screen', $app), ['outcome' => 'cleared']);
        $this->actingAs($exec1)->post(route('admin.applications.endorse', $app), ['decision' => 'endorsed', 'endorsement_method' => 'electronic']);
        $this->actingAs($exec2)->post(route('admin.applications.endorse', $app), ['decision' => 'endorsed', 'endorsement_method' => 'electronic']);

        // Council review -> pauses at AwaitingGeneralBodyConferral
        $this->actingAs($genSec)->post(route('admin.applications.council-decision', $app), [
            'decision' => 'approved', 'meeting_reference' => 'EXCO-HON-2026', 'meeting_date' => now()->toDateString(),
        ]);
        $this->assertSame(ApplicationStatus::AwaitingGeneralBodyConferral, $app->fresh()->status);

        // General Body Conferral -> unlocks ₦10,000 registration fee
        $this->actingAs($genSec)->post(route('admin.applications.honorary-conferral', $app), [
            'decision' => 'conferred',
            'general_body_meeting_reference' => 'AGM-2026-HON-01',
            'conferral_date' => now()->toDateString(),
            'resolution_summary' => 'Unanimously conferred by the General Body.',
        ]);
        $this->assertSame(ApplicationStatus::AwaitingRegistrationFee, $app->fresh()->status);

        $regInv = $app->fresh()->invoices()->where('invoice_type', InvoiceType::RegistrationFee->value)->firstOrFail();
        $this->assertSame(1000000, $regInv->amount_kobo);

        // Pay registration fee -> completes Honorary registration
        $res2 = $this->actingAs($nominee)->post(route('payments.online', $regInv), ['provider' => 'paystack']);
        $this->actingAs($nominee)->post(route('payments.sandbox.complete', basename((string) $res2->headers->get('Location'))), ['outcome' => 'success']);

        $member = $nominee->fresh()->member()->with('activeCertificate')->firstOrFail();
        $this->assertStringStartsWith('ABSID/HON/', $member->registration_number);
        $this->get(route('verify.token', $member->activeCertificate->verification_token))
            ->assertOk()
            ->assertSee('Honorary Member')
            ->assertSee($member->registration_number);
    }
}
