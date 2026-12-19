<?php

use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/profile');

    Route::get('settings/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('settings/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::delete('settings/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::delete('settings/sessions', [SecurityController::class, 'destroyOtherSessions'])
        ->middleware([RequirePassword::class, 'throttle:6,1'])
        ->name('security.sessions.destroy-others');

    Route::delete('settings/sessions/{key}', [SecurityController::class, 'destroySession'])
        ->middleware([RequirePassword::class, 'throttle:12,1'])
        ->where('key', '[a-f0-9]{64}')
        ->name('security.sessions.destroy');

    Route::post('settings/two-factor-email', [SecurityController::class, 'enableEmailTwoFactor'])
        ->middleware([RequirePassword::class, 'throttle:6,1'])
        ->name('security.two-factor-email.enable');

    Route::delete('settings/two-factor-email', [SecurityController::class, 'disableEmailTwoFactor'])
        ->middleware([RequirePassword::class, 'throttle:6,1'])
        ->name('security.two-factor-email.disable');

    Route::delete('settings/trusted-devices', [SecurityController::class, 'destroyTrustedDevices'])
        ->middleware([RequirePassword::class, 'throttle:6,1'])
        ->name('security.trusted-devices.destroy-all');

    Route::delete('settings/trusted-devices/{device}', [SecurityController::class, 'destroyTrustedDevice'])
        ->middleware([RequirePassword::class, 'throttle:12,1'])
        ->whereNumber('device')
        ->name('security.trusted-devices.destroy');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    Route::inertia('settings/appearance', 'settings/appearance')->name('appearance.edit');
    Route::inertia('settings/language', 'settings/language')->name('language.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
