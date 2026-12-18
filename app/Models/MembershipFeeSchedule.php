<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipFeeSchedule extends Model
{
    protected $fillable = [
        'membership_category_id', 'application_fee_kobo', 'registration_fee_kobo',
        'currency', 'effective_from', 'effective_to', 'approved_by',
        'approval_reference', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'application_fee_kobo' => 'integer',
            'registration_fee_kobo' => 'integer',
            'effective_from' => 'datetime',
            'effective_to' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function totalInitialKobo(): int
    {
        return $this->application_fee_kobo + $this->registration_fee_kobo;
    }

    public static function formatNgn(int $kobo): string
    {
        return '₦'.number_format($kobo / 100, 0);
    }
}
