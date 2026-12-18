<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'reference', 'user_id', 'membership_category_id', 'fee_schedule_id',
        'applicant_type', 'status', 'current_revision', 'form_issued_at', 'form_issued_by',
        'submitted_at', 'approved_at', 'rejected_at', 'completed_at',
        'declaration_accepted', 'good_character_declared', 'rules_accepted',
        'privacy_acknowledged', 'declaration_signed_name', 'declaration_signed_at',
        'declaration_ip', 'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'current_revision' => 'integer',
            'form_issued_at' => 'datetime',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'completed_at' => 'datetime',
            'declaration_accepted' => 'boolean',
            'good_character_declared' => 'boolean',
            'rules_accepted' => 'boolean',
            'privacy_acknowledged' => 'boolean',
            'declaration_signed_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(MembershipCategory::class, 'membership_category_id');
    }

    public function feeSchedule(): BelongsTo
    {
        return $this->belongsTo(MembershipFeeSchedule::class, 'fee_schedule_id');
    }

    public function formIssuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'form_issued_by');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(ApplicantProfile::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ApplicationRevision::class)->orderByDesc('revision_number');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicationDocument::class);
    }

    public function endorsements(): HasMany
    {
        return $this->hasMany(ApplicationEndorsement::class);
    }

    public function validCurrentEndorsements(): HasMany
    {
        return $this->hasMany(ApplicationEndorsement::class)
            ->where('application_revision', $this->current_revision)
            ->where('decision', 'endorsed')
            ->where('is_valid', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ApplicationReview::class)->latest('reviewed_at');
    }

    public function councilDecisions(): HasMany
    {
        return $this->hasMany(CouncilDecision::class)->latest('decided_at');
    }

    public function honoraryNomination(): HasOne
    {
        return $this->hasOne(HonoraryNomination::class);
    }

    public function honoraryConferral(): HasOne
    {
        return $this->hasOne(HonoraryConferral::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class)->orderBy('created_at');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function displayName(): string
    {
        $profile = $this->profile;
        if ($this->applicant_type === 'business' && $profile?->business_name) {
            return $profile->business_name;
        }

        return $profile?->full_name ?: $this->user?->name ?: $this->reference;
    }

    public function validEndorsementCount(): int
    {
        return $this->endorsements()
            ->where('application_revision', $this->current_revision)
            ->where('decision', 'endorsed')
            ->where('is_valid', true)
            ->distinct('executive_user_id')
            ->count('executive_user_id');
    }
}
