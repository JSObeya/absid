<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TrainingProgramme extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'title', 'slug', 'type', 'summary', 'description', 'instructor_name',
        'venue', 'is_online', 'starts_at', 'ends_at', 'capacity',
        'is_paid', 'fee_kobo', 'status', 'members_only',
        'learning_resource_path', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_online' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'capacity' => 'integer',
            'is_paid' => 'boolean',
            'fee_kobo' => 'integer',
            'members_only' => 'boolean',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function activeRegistrationsCount(): int
    {
        return $this->registrations()->whereIn('status', ['registered', 'attended'])->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->activeRegistrationsCount() >= $this->capacity;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
