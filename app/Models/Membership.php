<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Membership extends Model
{
    protected $guarded = ['_id'];

    protected function casts(): array
    {
        return ['verified_at' => 'datetime', 'revoked_at' => 'datetime', 'guest_count' => 'integer', 'participated_at' => 'datetime'];
    }
}
