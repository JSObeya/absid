<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class TechnicalResource extends Model
{
    use SoftDeletes;
    public const TYPES = ['article', 'pdf', 'link', 'video', 'training_handout', 'checklist', 'maintenance', 'case_study', 'troubleshooting', 'diagram', 'tool', 'regulatory', 'manufacturer'];

    protected $fillable = [
        'attachments', 'tags', 'assigned_to', 'publisher', 'equipment', 'next_review', 'reminded_at', 'approved_version',
        'resource_category_id', 'title', 'slug', 'resource_type', 'summary', 'body',
        'file_path', 'external_url', 'access_level', 'source_attribution',
        'author_name', 'is_safety_critical', 'review_status',
        'reviewed_by', 'reviewed_at', 'published_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'attachments'=>'array', 'is_safety_critical' => 'boolean',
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

    protected static function booted(): void
    {
        static::creating(function (self $item) {
            if ($item->review_status === 'approved') {
                $item->approved_version = 1;
            }
        });
        static::updating(function (self $item) {
            if ($item->isDirty(['attachments','tags','title', 'summary', 'body', 'file_path', 'external_url', 'access_level', 'is_safety_critical',
                'source_attribution', 'author_name', 'resource_category_id', 'resource_type', 'publisher', 'equipment'])) {
                $item->version++;
                $item->review_status = 'draft';
                $item->approved_version = $item->reviewed_by = $item->reviewed_at = $item->published_at = null;
                $item->next_review = $item->reminded_at = null;
            }
        });
    }

    public function scopeReleased($query)
    {
        return $query->where('review_status', 'approved')->whereColumn('approved_version', 'version')
            ->whereIn('access_level', ['public', 'members_only'])->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->review_status === 'approved' && $this->approved_version === $this->version && $this->published_at?->isPast();
    }
}
