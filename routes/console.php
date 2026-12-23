<?php

use App\Jobs\ProcessEvents;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\EventLifecycleService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('account:make-admin {email}', function () {
    $user = User::where('normalized_email', strtolower(trim($this->argument('email'))))->first();
    if (! $user || $user->status !== 'active' || ! $user->hasVerifiedEmail()) {
        $this->error('Se requiere una cuenta activa con correo verificado.');

        return 1;
    }
    $user->forceFill(['global_role' => 'admin'])->save();
    $user->increment('session_version');
    AuditLog::create(['actor_id' => 'trusted-console', 'target_user_id' => (string) $user->id,
        'action' => 'account.admin.granted', 'reason' => 'Asignación explícita desde consola de confianza']);
    $this->info('Rol asignado; sesiones revocadas. Debe configurar MFA antes de acceder a administración.');
})->purpose('Provision an administrator from an existing verified account; never enables MFA by itself');

Artisan::command('events:lifecycle', function () {
    app(EventLifecycleService::class)->run();
    $this->info('Lifecycle processed.');
});
Schedule::job(new ProcessEvents)->everyMinute()->withoutOverlapping(5)->onOneServer();
