<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model
{
    protected $fillable = [
        'training_programme_id', 'user_id', 'member_id', 'participant_name',
        'participant_email', 'participant_phone', 'status', 'attendance_marked_at',
        'attendance_marked_by', 'certificate_number', 'certificate_issued_at', 'feedback_notes',
    ];

    protected function casts(): array
    {
        return [
            'attendance_marked_at' => 'datetime',
            'certificate_issued_at' => 'datetime',
        ];
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(TrainingProgramme::class, 'training_programme_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }
}
