<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Auth\MfaController;
use App\Http\Controllers\EventAccessController;
use App\Http\Controllers\EventManagementController;
use App\Http\Controllers\GiftController;
use App\Http\Controllers\InvitationAccessController;
use App\Http\Controllers\ParticipationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
});
Route::get('/privacy', fn () => Inertia::render('PublicInfo', ['mode' => 'privacy']));
Route::get('/contribute', fn () => Inertia::render('PublicInfo', ['mode' => 'contribute']));

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => Inertia::render('Auth/AccountForm', ['mode' => 'login']))->name('login');
    Route::post('/login', [AccountController::class, 'login'])->middleware('throttle:account')->name('login.store');
    Route::get('/register', fn () => Inertia::render('Auth/AccountForm', ['mode' => 'register']))->name('register');
    Route::post('/register', [AccountController::class, 'register'])->middleware('throttle:account')->name('register.store');
    Route::get('/forgot-password', fn () => Inertia::render('Auth/AccountForm', ['mode' => 'forgot']))->name('password.request');
    Route::post('/forgot-password', [AccountController::class, 'forgot'])->middleware('throttle:account')->name('password.email');
    Route::get('/reset-password/{token}', fn (Request $request, string $token) => Inertia::render('Auth/AccountForm', [
        'mode' => 'reset', 'token' => $token, 'email' => is_string($request->query('email')) ? $request->query('email') : '',
    ]))->name('password.reset');
    Route::post('/reset-password', [AccountController::class, 'reset'])->middleware('throttle:account')->name('password.update');
    Route::get('/two-factor-challenge', [MfaController::class, 'challenge'])->name('mfa.challenge');
    Route::post('/two-factor-challenge', [MfaController::class, 'verify'])->middleware('throttle:challenge');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AccountController::class, 'logout'])->name('logout');
    Route::get('/verify-email', fn () => Inertia::render('Auth/VerifyEmail'))->name('verification.notice');
    Route::post('/email/verification-notification', [AccountController::class, 'resendVerification'])->middleware('throttle:challenge');
    Route::get('/verify-email/{id}/{hash}', [AccountController::class, 'verify'])->middleware(['signed', 'throttle:challenge'])->name('verification.verify');
    Route::middleware('verified')->group(function () {
        Route::get('/dashboard', [EventManagementController::class, 'index'])->name('dashboard');
        Route::get('/events/create', [EventManagementController::class, 'create']);
        Route::post('/events', [EventManagementController::class, 'store']);
        Route::get('/events/{event}/edit', [EventManagementController::class, 'edit']);
        Route::put('/events/{event}', [EventManagementController::class, 'update']);
        Route::post('/events/{event}/publish', [EventManagementController::class, 'publish']);
        Route::post('/events/{event}/cancel', [EventManagementController::class, 'cancel']);
        Route::post('/events/{event}/cover', [EventManagementController::class, 'cover']);
        Route::get('/events/{event}/cover', [EventManagementController::class, 'showCover']);
        Route::get('/account/security', [MfaController::class, 'security'])->name('security');
        Route::post('/account/profile', [ProfileController::class, 'update']);
        Route::get('/account/export', [ProfileController::class, 'export']);
        Route::post('/account/mfa', [MfaController::class, 'enable'])->middleware('throttle:challenge');
        Route::post('/account/mfa/confirm', [MfaController::class, 'confirm'])->middleware('throttle:challenge');
        Route::post('/account/mfa/recovery-codes', [MfaController::class, 'regenerate'])->middleware('throttle:challenge');
        Route::post('/account/sessions/revoke', [AccountController::class, 'revokeSessions'])->middleware('throttle:challenge');
        Route::get('/events/{event}', [EventAccessController::class, 'show'])->name('events.show');
        Route::get('/events/{event}/gifts', [GiftController::class, 'index']);
        Route::post('/events/{event}/gift-preview', [GiftController::class, 'preview'])->middleware('throttle:challenge');
        Route::post('/events/{event}/gifts', [GiftController::class, 'save']);
        Route::post('/events/{event}/gifts/{gift}', [GiftController::class, 'save']);
        Route::delete('/events/{event}/gifts/{gift}', [GiftController::class, 'destroy']);
        Route::get('/events/{event}/gifts/{gift}/image', [GiftController::class, 'image']);
        Route::post('/events/{event}/gifts/{gift}/reserve', [ReservationController::class, 'save']);
        Route::post('/events/{event}/gifts/{gift}/received', [ReservationController::class, 'received']);
        Route::get('/events/{event}/guests', [ParticipationController::class, 'index']);
        Route::post('/events/{event}/invitations', [ParticipationController::class, 'invite'])->middleware('throttle:challenge');
        Route::post('/events/{event}/invitations/{invitation}/resend', [ParticipationController::class, 'resend'])->middleware('throttle:challenge');
        Route::post('/events/{event}/invitations/{invitation}/revoke', [ParticipationController::class, 'revoke']);
        Route::post('/events/{event}/invitations/{invitation}/contact', [ParticipationController::class, 'changeContact'])->middleware('throttle:challenge');
        Route::post('/events/{event}/invitations/{invitation}/reinstate', [ParticipationController::class, 'reinstate'])->middleware('throttle:challenge');
        Route::post('/events/{event}/rsvp', [ParticipationController::class, 'rsvp']);
        Route::post('/invitations/{token}/challenge', [InvitationAccessController::class, 'issue'])->middleware('throttle:challenge');
        Route::post('/invitations/{token}/verify', [InvitationAccessController::class, 'verify'])->middleware('throttle:challenge');
        Route::middleware('admin.mfa')->group(function () {
            Route::get('/admin', [AdminController::class, 'index'])->name('admin');
            Route::post('/admin/users/{user}', [AdminController::class, 'moderate']);
            Route::post('/admin/outbox/{outbox}/retry', [AdminController::class, 'retry']);
            Route::post('/admin/support/events/{event}', [EventAccessController::class, 'support'])->middleware('throttle:challenge');
        });
    });
});

Route::get('/e/{slug}', [EventAccessController::class, 'portal'])->name('events.portal');
Route::get('/invitations/{token}', [InvitationAccessController::class, 'portal'])
    ->where('token', '[A-Za-z0-9]{64}')->name('invitation.portal');
