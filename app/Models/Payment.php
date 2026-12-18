<?php

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class Payment extends Model
{
    protected $fillable = [
        'reference', 'invoice_id', 'user_id', 'provider', 'provider_reference',
        'amount_kobo', 'currency', 'status', 'paid_at', 'verified_at',
        'verified_by', 'evidence_path', 'evidence_notes', 'rejection_reason', 'gateway_response',
    ];

    protected function casts(): array
    {
        return [
            'provider' => PaymentProvider::class,
            'status' => PaymentStatus::class,
            'amount_kobo' => 'integer',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'gateway_response' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Prevent silently mutating financial amounts/references on already-verified payments
        static::updating(function (Payment $payment) {
            $originalStatus = $payment->getOriginal('status');
            $originalStatusValue = $originalStatus instanceof PaymentStatus ? $originalStatus->value : $originalStatus;
            if ($originalStatusValue === PaymentStatus::Verified->value) {
                $immutable = ['amount_kobo', 'currency', 'reference', 'invoice_id', 'user_id'];
                foreach ($immutable as $col) {
                    if ($payment->isDirty($col)) {
                        throw new LogicException("Cannot modify {$col} on a verified payment. Record a financial adjustment instead.");
                    }
                }
            }
        });

        static::deleting(function (Payment $payment) {
            if ($payment->status === PaymentStatus::Verified) {
                throw new LogicException('Verified payments cannot be deleted. Record a reversal adjustment instead.');
            }
        });
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(PaymentReceipt::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(FinancialAdjustment::class);
    }

    public function formattedAmount(): string
    {
        return '₦'.number_format($this->amount_kobo / 100, 2);
    }
}
