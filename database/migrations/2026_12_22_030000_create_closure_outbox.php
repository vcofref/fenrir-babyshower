<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use MongoDB\Laravel\Schema\Blueprint;

return new class extends Migration
{
    protected $connection = 'mongodb';

    public function up(): void
    {
        Schema::connection('mongodb')->create('notification_outbox', function (Blueprint $c) {
            $c->unique('dedup_key');
            $c->index(['status', 'purge_at']);
        });
        Schema::connection('mongodb')->create('event_closures', function (Blueprint $c) {
            $c->unique('event_ref');
            $c->index('phase');
        });
    }

    public function down(): void
    {
        Schema::connection('mongodb')->dropIfExists('notification_outbox');
        Schema::connection('mongodb')->dropIfExists('event_closures');
    }
};
