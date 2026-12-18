<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ResourceCategory extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    public function resources(): HasMany
    {
        return $this->hasMany(TechnicalResource::class);
    }
}
