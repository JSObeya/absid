<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WelfareReview extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['welfare_case_id', 'reviewer_id', 'action', 'comments'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function welfareCase(): BelongsTo
    {
        return $this->belongsTo(WelfareCase::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
