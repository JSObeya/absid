<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Member extends Model
{
    protected $fillable = [
        'user_id', 'application_id', 'membership_category_id', 'registration_number',
        'applicant_type', 'display_name', 'state', 'lga', 'status',
        'registered_at', 'status_changed_at', 'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'status' => MembershipStatus::class,
            'registered_at' => 'datetime',
            'status_changed_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(MembershipStatusHistory::class)->orderByDesc('created_at');
    }

    public function specializations(): BelongsToMany
    {
        return $this->belongsToMany(
            ProfessionalSpecialization::class,
            'member_specializations',
            'member_id',
            'professional_specialization_id'
        );
    }

    public function directoryListing(): HasOne
    {
        return $this->hasOne(DirectoryListing::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(MembershipCertificate::class)->orderByDesc('version');
    }

    public function activeCertificate(): HasOne
    {
        return $this->hasOne(MembershipCertificate::class)
            ->where('status', 'active')
            ->latestOfMany('version');
    }

    public function idCards(): HasMany
    {
        return $this->hasMany(MembershipIdCard::class)->orderByDesc('version');
    }

    public function activeIdCard(): HasOne
    {
        return $this->hasOne(MembershipIdCard::class)
            ->where('status', 'active')
            ->latestOfMany('version');
    }

    public function welfareCases(): HasMany
    {
        return $this->hasMany(WelfareCase::class);
    }

    public function eventRegistrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }
}
