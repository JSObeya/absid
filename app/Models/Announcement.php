<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use SoftDeletes;
    public const AUDIENCES = ['public', 'members', 'PRO', 'ASS', 'HON', 'applicants', 'executives'];

    public const CATEGORIES = ['general', 'membership', 'training', 'executive', 'safety', 'conference', 'regulatory'];

    public function scopeVisibleTo($query, ?User $user = null)
    {
        $audiences = ['public'];
        if ($user?->is_active) {
            $user->loadMissing('member.category');
            if ($user->isActiveMember()) {
                $audiences[] = 'members';
                if ($user->member?->category?->code) {
                    $audiences[] = $user->member->category->code;
                }
            } elseif (! $user->member && $user->hasRole('applicant')) {
                $audiences[] = 'applicants';
            }
            if ($user->executiveAppointments()->where('is_active', true)->whereDate('appointed_at', '<=', today())
                ->where(fn ($q) => $q->whereNull('ended_at')->orWhereDate('ended_at', '>=', today()))->exists()) {
                $audiences[] = 'executives';
            }
        }

        return $query->whereIn('audience', $audiences)->where('is_published', true)
            ->where('published_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('priority')->latest('published_at');
    }

    protected $fillable = ['expires_at', 'priority', 'category', 'title', 'body', 'audience', 'is_published', 'published_at', 'created_by'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
            'published_at' => 'datetime', 'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
