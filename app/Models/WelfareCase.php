<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WelfareCase extends Model
{
    protected $fillable = [
        'reference', 'member_id', 'assistance_category', 'summary', 'details',
        'requested_amount_kobo', 'approved_amount_kobo', 'status',
        'supporting_document_path', 'reviewed_by', 'approved_by', 'approved_at',
        'disbursed_by', 'disbursed_at', 'disbursement_reference', 'internal_notes',
    ];

    protected function casts(): array
    {
        return [
            'requested_amount_kobo' => 'integer',
            'approved_amount_kobo' => 'integer',
            'approved_at' => 'datetime',
            'disbursed_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(WelfareReview::class)->latest('created_at');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function disburser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disbursed_by');
    }
}
