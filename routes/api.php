<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\InboxController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Middleware\EnsureApiUserIsActive;
use Illuminate\Support\Facades\Route;

// The mobile app's door into the platform: JSON in, JSON out, a bearer token
// instead of a session. Everything here acts for the token's owner only.
Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register'])
        ->middleware('throttle:10,1')
        ->name('auth.register');

    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('auth.login');
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1')->name('auth.forgot');

    Route::middleware(['auth:sanctum', EnsureApiUserIsActive::class])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::delete('me', [AuthController::class, 'destroy'])->name('me.destroy');

        // Everything the app shows on its dashboard, in one round trip.
        Route::get('sync', SyncController::class)->name('sync');

        Route::get('profiles', [ProfileController::class, 'index'])->name('profiles.index');
        Route::post('profiles', [ProfileController::class, 'store'])->name('profiles.store');
        Route::patch('profiles/{profile}', [ProfileController::class, 'update'])->name('profiles.update');
        Route::delete('profiles/{profile}', [ProfileController::class, 'destroy'])->name('profiles.destroy');
        Route::post('profiles/{profile}/current', [ProfileController::class, 'makeCurrent'])->name('profiles.current');

        Route::get('appointments', [InboxController::class, 'appointments'])->name('appointments.index');
        Route::patch('appointments/{appointment}', [InboxController::class, 'updateAppointment'])->name('appointments.update');

        Route::get('inquiries', [InboxController::class, 'inquiries'])->name('inquiries.index');
        Route::patch('inquiries/{inquiry}/read', [InboxController::class, 'readInquiry'])->name('inquiries.read');

        Route::get('posts', [ContentController::class, 'posts'])->name('posts.index');
        Route::post('posts', [ContentController::class, 'storePost'])->name('posts.store');
        Route::delete('posts/{post}', [ContentController::class, 'destroyPost'])->name('posts.destroy');
        Route::get('contacts', [ContentController::class, 'contacts'])->name('contacts.index');
        Route::post('contacts', [ContentController::class, 'storeContact'])->name('contacts.store');
        Route::delete('contacts/{contact}', [ContentController::class, 'destroyContact'])->name('contacts.destroy');

        Route::get('reviews', [InboxController::class, 'reviews'])->name('reviews.index');
        Route::get('inbox/counts', [InboxController::class, 'counts'])->name('inbox.counts');
    });
});
