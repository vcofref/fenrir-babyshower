<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Gift extends Model
{
    protected $guarded = ['_id'];

    protected $attributes = ['requested_qty' => 1, 'reserved_qty' => 0, 'received_qty' => 0, 'active' => true, 'position' => 0];
}
