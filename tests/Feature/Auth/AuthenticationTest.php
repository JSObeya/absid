<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Security\TwoFactorService;
use Database\Seeders\ProductionSeeder;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductionSeeder::class);
    }

    public function test_applicant_can_register_and_verify_email(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Aondona Terkura',
            'email' => 'aondona@example.com',
            'phone' => '+2348012345678',
            'password' => 'SolarPass2026!',
            'password_confirmation' => 'SolarPass2026!',
            'privacy_accepted' => '1',
        ]);

        $response->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'aondona@example.com')->firstOrFail();
        $this->assertTrue($user->hasRole('applicant'));
        $this->assertFalse($user->hasVerifiedEmail());

        Notification::assertSentTo($user, VerifyEmail::class);

        $verifyUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(30), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->actingAs($user)->get($verifyUrl)->assertRedirect(route('member.dashboard'));
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_user_can_login_reset_password_and_verify_totp_2fa(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'email' => 'installer@example.com',
            'password' => bcrypt('OldSecret99!'),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->post('/login', [
            'email' => 'installer@example.com',
            'password' => 'OldSecret99!',
        ])->assertRedirect(route('member.dashboard'));

        $this->post('/logout')->assertRedirect(route('home'));

        // Password reset flow
        $token = Password::createToken($user);
        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'NewSolarPass99!',
            'password_confirmation' => 'NewSolarPass99!',
        ])->assertRedirect(route('login'));

        // Enable TOTP 2FA and verify QR rendering + challenge
        $twoFactor = app(TwoFactorService::class);
        $secret = $twoFactor->generateSecret();
        $this->assertStringContainsString('<svg', $twoFactor->getQrCodeSvg($user, $secret));
        $user->two_factor_secret = $secret;
        $user->two_factor_recovery_codes = $twoFactor->generateRecoveryCodes();
        $user->two_factor_confirmed_at = now();
        $user->save();

        $this->post('/login', [
            'email' => 'installer@example.com',
            'password' => 'NewSolarPass99!',
        ])->assertRedirect(route('two-factor.challenge'));

        $validCode = $twoFactor->getCode($secret, (int) floor(time() / 30));
        $this->post(route('two-factor.challenge.verify'), ['code' => $validCode])
            ->assertRedirect(route('member.dashboard'));
    }
}
