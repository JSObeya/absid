<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MembershipCategory extends Model
{
    protected $fillable = [
        'name', 'slug', 'code', 'description', 'eligibility_summary',
        'allows_self_application', 'requires_general_body_conferral',
        'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'allows_self_application' => 'boolean',
            'requires_general_body_conferral' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function feeSchedules(): HasMany
    {
        return $this->hasMany(MembershipFeeSchedule::class);
    }

    public function activeFeeSchedule(): HasOne
    {
        return $this->hasOne(MembershipFeeSchedule::class)
            ->where('is_active', true)
            ->latest('effective_from');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(Member::class);
    }
}
