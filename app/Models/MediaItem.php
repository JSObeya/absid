<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MediaItem extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'gallery_album_id', 'clearance', 'title', 'caption', 'alt_text', 'file_path', 'album',
        'is_illustrative', 'is_published', 'uploaded_by', 'source', 'position', 'archived_at', 'mime', 'bytes',
    ];

    protected function casts(): array
    {
        return [
            'is_illustrative' => 'boolean',
            'is_published' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function scopeInGallery($query)
    {
        return $query->where('is_published',true)->whereNull('archived_at')
            ->where(fn ($q)=>$q->whereNull('gallery_album_id')->orWhereIn('gallery_album_id',
                \Illuminate\Support\Facades\DB::table('gallery_albums')->select('id')->where('published',true)));
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
