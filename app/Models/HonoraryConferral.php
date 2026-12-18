<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HonoraryConferral extends Model
{
    protected $fillable = [
        'application_id', 'decision', 'general_body_meeting_reference',
        'conferral_date', 'resolution_summary', 'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'conferral_date' => 'date',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
