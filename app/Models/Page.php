<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Page extends Model
{
    protected $fillable = [
        'reviewer_id', 'expires_at', 'template', 'indexable', 'social_image_id',
        'title', 'slug', 'excerpt', 'body', 'meta_title', 'meta_description',
        'status', 'published_at', 'scheduled_at', 'is_system_page', 'created_by', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime', 'published_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'is_system_page' => 'boolean',
            'indexable' => 'boolean',
        ];
    }

    public function isPublished(): bool
    {
        return (! $this->expires_at || $this->expires_at->isFuture()) && $this->status === 'published'
            && ($this->published_at === null || $this->published_at->isPast());
    }

    public function scopeUnexpired($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
