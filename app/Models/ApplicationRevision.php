<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationRevision extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'application_id', 'revision_number', 'snapshot',
        'material_change', 'change_summary', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'revision_number' => 'integer',
            'snapshot' => 'array',
            'material_change' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
