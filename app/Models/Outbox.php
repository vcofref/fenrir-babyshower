<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Outbox extends Model
{
    protected $table = 'notification_outbox';

    protected $guarded = ['_id'];

    protected $hidden = ['payload'];
}
