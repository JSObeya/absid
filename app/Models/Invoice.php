<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Invoice extends Model
{
    protected $fillable = [
        'invoice_number', 'user_id', 'application_id', 'event_registration_id',
        'invoice_type', 'description', 'amount_kobo', 'currency',
        'status', 'due_at', 'paid_at', 'fee_schedule_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'invoice_type' => InvoiceType::class,
            'status' => InvoiceStatus::class,
            'amount_kobo' => 'integer',
            'due_at' => 'datetime',
            'paid_at' => 'datetime',
            'fee_schedule_snapshot' => 'array',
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

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function verifiedPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', \App\Enums\PaymentStatus::Verified->value);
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
