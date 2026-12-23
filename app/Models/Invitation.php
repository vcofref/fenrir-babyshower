<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Invitation extends Model
{
    protected $guarded = ['_id'];

    protected $hidden = ['token_hash', 'code_hash', 'normalized_contact'];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'code_expires_at' => 'datetime'];
    }
}
