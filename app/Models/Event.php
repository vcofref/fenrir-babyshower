<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class Event extends Model
{
    protected $guarded = ['_id'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'delete_at' => 'datetime', 'capacity' => 'integer', 'estimated_guests' => 'integer', 'expected_people' => 'integer', 'access_version' => 'integer', 'allow_companions' => 'boolean', 'reminder_hours' => 'integer'];
    }

    public function isAccessible(): bool
    {
        return in_array($this->status, ['published', 'grace_period'], true)
            && $this->delete_at && $this->delete_at->isFuture();
    }
}
