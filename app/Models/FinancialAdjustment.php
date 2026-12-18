<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialAdjustment extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'payment_id', 'invoice_id', 'adjustment_type', 'amount_kobo',
        'reason', 'reference', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_kobo' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
