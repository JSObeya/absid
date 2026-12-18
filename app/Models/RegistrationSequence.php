<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationSequence extends Model
{
    protected $fillable = ['category_code', 'year', 'last_number'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'last_number' => 'integer',
        ];
    }
}
