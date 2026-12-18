<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouncilDecision extends Model
{
    protected $fillable = [
        'application_id', 'decision', 'meeting_reference', 'meeting_date',
        'summary', 'recorded_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'meeting_date' => 'date',
            'decided_at' => 'datetime',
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
