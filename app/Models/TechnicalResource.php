<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicalResource extends Model
{
    protected $fillable = [
        'resource_category_id', 'title', 'slug', 'resource_type', 'summary', 'body',
        'file_path', 'external_url', 'access_level', 'source_attribution',
        'author_name', 'is_safety_critical', 'review_status',
        'reviewed_by', 'reviewed_at', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_safety_critical' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ResourceCategory::class, 'resource_category_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPublished(): bool
    {
        return $this->review_status === 'approved' && $this->published_at?->isPast();
    }
}
