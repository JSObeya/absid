<?php

namespace Tests\Feature\Security;

use App\Models\AuditLog;
use App\Models\ExecutiveAppointment;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminOfficialRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_register_official_with_role_verification_and_executive_appointment(): void
    {
        $this->seed(ProductionSeeder::class);

        $superAdmin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');

        $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'Engr. Test Official',
            'email' => '  Official.Test@Example.com ',
            'phone' => '+2348012345678',
            'password' => 'SolarPass2027',
            'password_confirmation' => 'SolarPass2027',
            'roles' => ['executive_council'],
            'mark_verified' => '1',
            'record_appointment' => '1',
            'appointment_title' => 'Vice President',
            'appointed_at' => now()->toDateString(),
        ])->assertRedirect()->assertSessionHas('success');

        $official = User::where('email', 'official.test@example.com')->firstOrFail();
        $this->assertSame('Engr. Test Official', $official->name);
        $this->assertTrue($official->is_active);
        $this->assertTrue($official->hasVerifiedEmail());
        $this->assertTrue($official->hasRole('executive_council'));
        $this->assertTrue(Hash::check('SolarPass2027', $official->password));

        $appointment = ExecutiveAppointment::where('user_id', $official->id)->firstOrFail();
        $this->assertSame('Vice President', $appointment->title);
        $this->assertTrue($appointment->is_active);
        $this->assertTrue($appointment->can_endorse);

        $this->assertTrue(AuditLog::where('event', 'security.user_created_by_admin')->where('auditable_id', $official->id)->exists());
        $this->assertTrue(AuditLog::where('event', 'governance.executive_appointed')->where('auditable_id', $appointment->id)->exists());
    }

    public function test_super_admin_can_register_official_with_password_setup_email_and_no_manual_password(): void
    {
        Notification::fake();
        $this->seed(ProductionSeeder::class);

        $superAdmin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');

        $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'Finance Officer Sample',
            'email' => 'finance.official@example.com',
            'roles' => ['finance_officer'],
            'mark_verified' => '0',
            'send_reset_link' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $official = User::where('email', 'finance.official@example.com')->firstOrFail();
        $this->assertFalse($official->hasVerifiedEmail());
        $this->assertTrue($official->hasRole('finance_officer'));
        Notification::assertSentTo($official, ResetPassword::class);
    }

    public function test_unauthorized_roles_cannot_register_officials_and_validation_enforces_credentials(): void
    {
        $this->seed(ProductionSeeder::class);

        $superAdmin = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('super_admin');
        $financeOfficer = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('finance_officer');
        $applicant = User::factory()->create(['email_verified_at' => now()])
            ->assignRole('applicant');

        $payload = [
            'name' => 'Unauthorized Official',
            'email' => 'unauth@example.com',
            'password' => 'SolarPass2027',
            'password_confirmation' => 'SolarPass2027',
            'roles' => ['president'],
        ];

        $this->actingAs($applicant)->post(route('admin.users.store'), $payload)->assertForbidden();
        $this->actingAs($financeOfficer)->post(route('admin.users.store'), $payload)->assertForbidden();

        // Missing both password and send_reset_link fails cleanly
        $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'Missing Creds',
            'email' => 'missing.creds@example.com',
            'roles' => ['auditor'],
        ])->assertSessionHasErrors('password');

        // Duplicate email (case-insensitive) fails cleanly
        $this->actingAs($superAdmin)->post(route('admin.users.store'), [
            'name' => 'Duplicate Email',
            'email' => strtoupper($superAdmin->email),
            'password' => 'SolarPass2027',
            'password_confirmation' => 'SolarPass2027',
            'roles' => ['auditor'],
        ])->assertSessionHasErrors('email');
    }
}
