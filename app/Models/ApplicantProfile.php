<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantProfile extends Model
{
    protected $fillable = [
        'application_id', 'full_name', 'business_name', 'contact_person',
        'phone', 'email', 'state', 'lga', 'address', 'occupation',
        'specialization_summary', 'qualifications', 'industry_involvement',
        'technical_training', 'certifications', 'experience_years',
        'experience_summary', 'practice_evidence_notes',
        'cac_registration_number', 'photo_path',
    ];

    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
