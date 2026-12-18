<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationEndorsement extends Model
{
    protected $fillable = [
        'application_id', 'application_revision', 'executive_user_id',
        'executive_appointment_id', 'executive_role_snapshot', 'decision',
        'endorsement_method', 'signed_document_path', 'comments', 'is_valid',
        'invalidated_at', 'invalidation_reason', 'endorsed_at',
    ];

    protected function casts(): array
    {
        return [
            'application_revision' => 'integer',
            'is_valid' => 'boolean',
            'invalidated_at' => 'datetime',
            'endorsed_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function executive(): BelongsTo
    {
        return $this->belongsTo(User::class, 'executive_user_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(ExecutiveAppointment::class, 'executive_appointment_id');
    }
}
