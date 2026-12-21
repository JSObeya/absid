<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaItem extends Model
{
    protected $fillable = [
        'title', 'caption', 'alt_text', 'file_path', 'album',
        'is_illustrative', 'is_published', 'uploaded_by', 'source', 'position', 'archived_at', 'mime', 'bytes',
    ];

    protected function casts(): array
    {
        return [
            'is_illustrative' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
