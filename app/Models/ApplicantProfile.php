<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantProfile extends Model
{
    public const AGE_RANGES = [
        '15 - 20 yrs',
        '21 - 30 yrs',
        '31 - 40 yrs',
        '41 - 50 yrs',
        '51 - 70 yrs',
    ];

    public const GENDERS = [
        'Male',
        'Female',
        'Prefer not to say',
    ];

    public const NATURE_OF_WORK_OPTIONS = [
        'Solar installer',
        'Solar sales/dealership',
        'Design/consultancy',
        'Maintenance/repairs',
        'Manufacturing',
        'Training',
        'Other',
    ];

    public const MEMBERSHIP_REASON_OPTIONS = [
        'Professional networking',
        'Training/Certification',
        'Business development',
        'Standards and professional practice',
        'Advocacy',
        'Others',
    ];

    public const CONTRIBUTION_AREA_OPTIONS = [
        'Technical training',
        'Standards/safety',
        'Mentoring',
        'Events',
        'Research/innovation',
        'Publicity',
        'Administration',
        'Other',
    ];

    public const FORM_STEP_LABELS = [
        1 => 'A. Personal Info',
        2 => 'B. Professional / Business',
        3 => 'C & D. Interest & Referees',
        4 => 'Upload Docs / Signed Form',
        5 => 'E. Declaration & Submit',
    ];

    public const OFFICIAL_DECLARATION_TEXT = 'I declare that the information supplied in this application is, to the best of my knowledge, true and accurate. If admitted, I shall not establish, register, promote, finance, operate or participate in any parallel or competing association or union seeking to represent similar vision, mission or objectives within the State. I agree to abide by the Constitution, regulations, professional standards and lawful decisions of ABSID, and to fulfil applicable membership obligations, including disciplinary actions, approved dues and levies.';

    protected $fillable = [
        'application_id', 'full_name', 'business_name', 'contact_person',
        'age_range', 'gender', 'nationality',
        'phone', 'alt_phone', 'email', 'state', 'lga', 'town', 'address', 'business_address',
        'occupation', 'nature_of_work', 'nature_of_work_other', 'main_products_services', 'areas_of_operation',
        'specialization_summary', 'qualifications', 'industry_involvement',
        'technical_training', 'certifications', 'experience_years',
        'experience_summary', 'practice_evidence_notes',
        'membership_reasons', 'membership_reasons_other',
        'contribution_areas', 'contribution_areas_other', 'trade_associations',
        'referee_1_name', 'referee_1_org_position', 'referee_1_phone',
        'referee_2_name', 'referee_2_org_position', 'referee_2_phone',
        'cac_registration_number', 'photo_path',
        'last_step', 'last_focused_field', 'last_saved_at',
    ];

    protected function casts(): array
    {
        return [
            'experience_years' => 'integer',
            'nature_of_work' => 'array',
            'membership_reasons' => 'array',
            'contribution_areas' => 'array',
            'last_step' => 'integer',
            'last_saved_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
