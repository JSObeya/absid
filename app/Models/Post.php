<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use SoftDeletes;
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

    public function featuredMediaId(): ?int
    {
        if (! $this->featured_image) {
            return null;
        }

        if (preg_match('~/media/files/(\d+)\z~', $this->featured_image, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    public function featuredImageUrl(): ?string
    {
        if (! $this->featured_image) {
            return null;
        }

        if (str_starts_with($this->featured_image, 'http://')
            || str_starts_with($this->featured_image, 'https://')
            || str_starts_with($this->featured_image, '/')) {
            return $this->featured_image;
        }

        return asset($this->featured_image);
    }

    public function featuredImageIsIllustrative(): bool
    {
        if (! $this->featured_image) {
            return false;
        }

        if (str_starts_with($this->featured_image, 'images/news/')) {
            return true;
        }

        if ($mediaId = $this->featuredMediaId()) {
            return (bool) MediaItem::whereKey($mediaId)->value('is_illustrative');
        }

        return false;
    }

    public function scopePublished($query)
    {
        return $query->unexpired()->where('status', 'published')
            ->where(function ($q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }
}
