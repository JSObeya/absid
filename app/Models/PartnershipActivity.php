<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PartnershipActivity extends Model
{
    protected $fillable = [
        'partner_id', 'title', 'activity_type', 'activity_date',
        'summary', 'memorandum_path', 'recorded_by',
    ];

    protected function casts(): array
    {
        return ['activity_date' => 'date'];
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }
}
