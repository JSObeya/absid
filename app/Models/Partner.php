<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Partner extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'name', 'slug', 'category', 'description', 'contact_person',
        'contact_email', 'contact_phone', 'website_url', 'logo_path',
        'approval_status', 'is_public', 'approved_by', 'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    public function activities(): HasMany
    {
        return $this->hasMany(PartnershipActivity::class)->latest('activity_date');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePubliclyApproved($query)
    {
        return $query->where('approval_status', 'approved')->where('is_public', true);
    }
}
