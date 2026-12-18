<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectoryListing extends Model
{
    protected $fillable = [
        'member_id', 'consent_given', 'consent_given_at', 'approval_status',
        'approved_by', 'approved_at', 'rejection_reason', 'business_name',
        'bio', 'services_offered', 'service_locations', 'state', 'lga',
        'business_phone', 'business_email', 'website_url', 'avatar_path', 'is_featured',
    ];

    protected function casts(): array
    {
        return [
            'consent_given' => 'boolean',
            'consent_given_at' => 'datetime',
            'approved_at' => 'datetime',
            'is_featured' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPubliclyVisible(): bool
    {
        return $this->consent_given
            && $this->approval_status === 'approved'
            && $this->member !== null
            && $this->member->status === \App\Enums\MembershipStatus::Active;
    }
}
