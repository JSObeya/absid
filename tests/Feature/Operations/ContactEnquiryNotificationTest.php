<?php

namespace Tests\Feature\Operations;

use App\Models\AuditLog;
use App\Models\ContactEnquiry;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\ContactEnquiryAlertNotification;
use App\Notifications\ContactEnquiryReplyNotification;
use App\Notifications\PortalEventNotification;
use Database\Seeders\ProductionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ContactEnquiryNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_submission_notifies_secretariat_officials_and_contact_email(): void
    {
        Notification::fake();
        $this->seed(ProductionSeeder::class);

        SystemSetting::setValue('contact_email', 'secretariat@absid.org', 'contact', 'string', true);

        $secretary = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('general_secretary');
        $applicant = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('applicant');

        $this->post(route('contact.store'), [
            'name' => 'Engr. Solar Visitor',
            'email' => 'visitor@example.com',
            'phone' => '+2348099988776',
            'subject' => 'Installer Training Schedule Question',
            'message' => 'Hello ABSID Secretariat, how do we register our technicians for the Q1 workshop?',
        ])->assertRedirect()->assertSessionHas('success');

        $enquiry = ContactEnquiry::where('email', 'visitor@example.com')->firstOrFail();
        $this->assertSame('+2348099988776', $enquiry->phone);
        $this->assertSame('new', $enquiry->status);

        // Active CMS/Secretariat official gets portal bell + email notification; applicant does not
        Notification::assertSentTo($secretary, PortalEventNotification::class, function (PortalEventNotification $n) {
            return str_contains($n->title, 'Installer Training Schedule Question')
                && $n->category === 'enquiry';
        });
        Notification::assertNotSentTo($applicant, PortalEventNotification::class);

        // Configured secretariat email receives full alert with Reply-To sender
        Notification::assertSentTo(
            new AnonymousNotifiable,
            ContactEnquiryAlertNotification::class,
            function (ContactEnquiryAlertNotification $notification, array $channels, AnonymousNotifiable $notifiable) {
                $mail = $notification->toMail($notifiable);

                return ($notifiable->routes['mail'] ?? null) === 'secretariat@absid.org'
                    && $mail->replyTo === [['visitor@example.com', 'Engr. Solar Visitor']];
            }
        );
    }

    public function test_authorized_official_can_reply_to_enquiry_and_resolve_with_audit_trail(): void
    {
        Notification::fake();
        $this->seed(ProductionSeeder::class);

        $secretary = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('general_secretary');
        $applicant = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('applicant');

        $enquiry = ContactEnquiry::create([
            'name' => 'Solar Dealer',
            'email' => 'dealer@example.com',
            'phone' => '+2348011122233',
            'subject' => 'Membership Application Enquiry',
            'message' => 'Can business entities apply for Professional Membership?',
            'status' => 'new',
        ]);

        // Unauthorized applicant cannot reply
        $this->actingAs($applicant)->post(route('admin.cms.enquiries.reply', $enquiry), [
            'reply_message' => 'Unauthorized reply attempt.',
        ])->assertForbidden();

        // Authorized official replies and resolves
        $this->actingAs($secretary)->post(route('admin.cms.enquiries.reply', $enquiry), [
            'reply_message' => 'Yes, business entities actively engaged in solar may apply via https://absid.org/membership.',
            'mark_resolved' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertSame('resolved', $enquiry->fresh()->status);
        $this->assertTrue(AuditLog::where('event', 'cms.enquiry_replied')->where('auditable_id', $enquiry->id)->exists());

        Notification::assertSentTo(
            new AnonymousNotifiable,
            ContactEnquiryReplyNotification::class,
            function (ContactEnquiryReplyNotification $notification, array $channels, AnonymousNotifiable $notifiable) {
                return ($notifiable->routes['mail'] ?? null) === ['dealer@example.com' => 'Solar Dealer']
                    && str_contains($notification->replyMessage, 'business entities actively engaged');
            }
        );

        // Admin CMS page displays phone number and Reply by Email UI
        $this->actingAs($secretary)->get(route('admin.cms.index'))
            ->assertOk()
            ->assertSee('+2348011122233')
            ->assertSee('Reply by Email');
    }
}
