<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Security\AuditLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CreateSuperAdminCommand extends Command
{
    protected $signature = 'absid:create-super-admin
                            {--name= : Full name of the Super Administrator}
                            {--email= : Email address of the Super Administrator}
                            {--phone= : Phone number (optional)}';

    protected $description = 'Securely bootstrap a Super Administrator account without hardcoded default passwords.';

    public function handle(AuditLogService $audit): int
    {
        if (! Role::where('name', 'super_admin')->exists()) {
            $this->error('Roles are not seeded yet. Run `php artisan db:seed --class=ProductionSeeder` first.');

            return self::FAILURE;
        }

        $name = $this->option('name') ?: $this->ask('Super Administrator full name');
        $email = $this->option('email') ?: $this->ask('Super Administrator email address');
        $phone = $this->option('phone') ?: $this->ask('Phone number (optional)', '');

        $password = $this->secret('Password (min 12 chars, mixed case, numbers & symbols)');
        $confirm = $this->secret('Confirm password');

        if ($password !== $confirm) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password],
            [
                'name' => ['required', 'string', 'min:3', 'max:150'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
            ]
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => strtolower(trim((string) $email)),
            'phone' => $phone ?: null,
            'password' => Hash::make((string) $password),
            'email_verified_at' => now(),
            'is_active' => true,
            'privacy_accepted' => true,
            'privacy_accepted_at' => now(),
        ]);

        $user->assignRole('super_admin');

        $audit->log('security.super_admin_created', $user, null, [
            'email' => $user->email,
            'via' => 'artisan:absid:create-super-admin',
        ], $user);

        $this->info("Super Administrator [{$user->email}] created successfully. Enroll 2FA upon first login.");

        return self::SUCCESS;
    }
}
