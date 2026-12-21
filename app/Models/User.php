<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'is_active',
        'preferred_theme',
        'notification_preferences',
        'privacy_accepted',
        'privacy_accepted_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'privacy_accepted' => 'boolean',
            'notification_preferences' => 'array',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
        ];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function executiveAppointments(): HasMany
    {
        return $this->hasMany(ExecutiveAppointment::class);
    }

    public function activeExecutiveAppointment(): ?ExecutiveAppointment
    {
        return $this->executiveAppointments()
            ->where('is_active', true)
            ->where('can_endorse', true)
            ->where(function ($q) {
                $q->whereNull('ended_at')->orWhere('ended_at', '>=', now()->toDateString());
            })
            ->latest('appointed_at')
            ->first();
    }

    public function canEndorseApplications(): bool
    {
        return $this->can('applications.endorse') && $this->activeExecutiveAppointment() !== null;
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function supportTickets(): HasMany
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function isActiveMember(): bool
    {
        return $this->is_active && $this->member !== null && $this->member->status === MembershipStatus::Active;
    }

    public function isPrivilegedUser(): bool
    {
        return $this->can('admin.access');
    }

    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }
}
