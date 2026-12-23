<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->create('gifts', fn (Blueprint $c) => $c->index('event_id'));
        Schema::connection('mongodb')->create('reservations', function (Blueprint $c) {
            $c->unique(['gift_id', 'membership_id']);
            $c->index('event_id');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('reservations');
        Schema::connection('mongodb')->dropIfExists('gifts');
    }
};
