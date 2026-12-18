<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HonoraryNomination extends Model
{
    protected $fillable = [
        'application_id', 'nominated_by', 'nominee_name', 'nominee_email',
        'citation', 'service_justification', 'nominated_at',
    ];

    protected function casts(): array
    {
        return [
            'nominated_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function nominator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nominated_by');
    }
}
