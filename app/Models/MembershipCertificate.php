<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MembershipCertificate extends Model
{
    protected $fillable = [
        'member_id', 'certificate_number', 'verification_token', 'version',
        'template_id', 'status', 'issued_at', 'issued_by',
        'revoked_at', 'revoked_by', 'revocation_reason', 'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'issued_at' => 'datetime',
            'revoked_at' => 'datetime',
            'snapshot' => 'array',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(DocumentTemplate::class, 'template_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isValid(): bool
    {
        return $this->status === 'active'
            && $this->member !== null
            && $this->member->status === \App\Enums\MembershipStatus::Active;
    }
}
