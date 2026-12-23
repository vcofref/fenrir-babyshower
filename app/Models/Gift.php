<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Gift extends Model
{
    protected $guarded = ['_id'];

    protected $attributes = ['requested_qty' => 1, 'reserved_qty' => 0, 'received_qty' => 0, 'active' => true, 'position' => 0];

    protected function casts(): array
    {
        return ['requested_qty' => 'integer', 'reserved_qty' => 'integer', 'received_qty' => 'integer', 'position' => 'integer', 'reference_price_clp' => 'integer', 'active' => 'boolean'];
    }
}
