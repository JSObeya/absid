<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    protected $fillable = [
        'reviewer_id', 'expires_at', 'tags', 'indexable', 'social_image_id',
        'title', 'slug', 'category', 'excerpt', 'body', 'featured_image',
        'featured_image_alt', 'is_featured', 'status', 'published_at',
        'meta_title', 'meta_description', 'author_id', 'approved_by',
    ];

    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'indexable' => 'boolean',
            'expires_at' => 'datetime', 'published_at' => 'datetime',
        ];
    }

    public function scopeUnexpired($query)
    {
        return $query->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function scopePublished($query)
    {
        return $query->unexpired()->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }
}
