<?php

use App\Enums\OnboardingStep;
use App\Http\Controllers\Onboarding\AccountController;
use App\Http\Controllers\Onboarding\AccountTypeController;
use App\Http\Controllers\Onboarding\CategoryController;
use App\Http\Controllers\Onboarding\CompleteController;
use App\Http\Controllers\Onboarding\PreferencesController;
use App\Http\Controllers\Onboarding\PreviewController;
use App\Http\Controllers\Onboarding\ProfileImageController;
use App\Http\Controllers\Onboarding\ProfileSetupController;
use App\Http\Controllers\Onboarding\TeamSetupController;
use App\Http\Controllers\Onboarding\UsernameController;
use App\Http\Middleware\EnsureOnboardingStepIsReachable;
use Illuminate\Support\Facades\Route;

/**
 * Build the middleware string that guards a step against being skipped.
 *
 * The guard always runs before `auth` so a guest part-way through the wizard is
 * sent back to their own step rather than to the login screen.
 */
$guards = fn (OnboardingStep $step): string => EnsureOnboardingStepIsReachable::class.':'.$step->value;

Route::prefix('onboarding')->name('onboarding.')->group(function () use ($guards) {
    Route::redirect('/', '/onboarding/account-type');

    // Answered signed out; the draft lives in the session until the account
    // step turns it into real records.

    Route::middleware($guards(OnboardingStep::AccountType))->group(function () {
        Route::get('account-type', [AccountTypeController::class, 'show'])->name('account-type');
        Route::post('account-type', [AccountTypeController::class, 'store'])->name('account-type.store');
    });

    Route::middleware($guards(OnboardingStep::Category))->group(function () {
        Route::get('category', [CategoryController::class, 'show'])->name('category');
        Route::post('category', [CategoryController::class, 'store'])->name('category.store');
    });

    Route::middleware($guards(OnboardingStep::Username))->group(function () {
        Route::get('username', [UsernameController::class, 'show'])->name('username');
        Route::get('username/available', [UsernameController::class, 'available'])
            ->middleware('throttle:60,1')
            ->name('username.available');
        Route::post('username', [UsernameController::class, 'store'])->name('username.store');
    });

    Route::middleware($guards(OnboardingStep::ProfileSetup))->group(function () {
        Route::get('profile', [ProfileSetupController::class, 'show'])->name('profile');
        Route::post('profile', [ProfileSetupController::class, 'store'])->name('profile.store');
    });

    Route::middleware($guards(OnboardingStep::ProfileImage))->group(function () {
        Route::get('profile-image', [ProfileImageController::class, 'show'])->name('profile-image');
        Route::post('profile-image', [ProfileImageController::class, 'store'])->name('profile-image.store');
    });

    Route::middleware($guards(OnboardingStep::Preview))->group(function () {
        Route::get('preview', [PreviewController::class, 'show'])->name('preview');
        Route::post('preview', [PreviewController::class, 'store'])->name('preview.store');
    });

    Route::middleware($guards(OnboardingStep::Account))->group(function () {
        Route::get('account', [AccountController::class, 'show'])->name('account');
        Route::post('account', [AccountController::class, 'store'])
            ->middleware('throttle:10,1')
            ->name('account.store');
    });

    // From here on the account exists, so these steps need a signed-in user.

    Route::middleware([$guards(OnboardingStep::CompanySetup), 'auth'])->group(function () {
        Route::get('team', [TeamSetupController::class, 'show'])->name('team');
        Route::post('team', [TeamSetupController::class, 'store'])->name('team.store');
        Route::post('team/skip', [TeamSetupController::class, 'skip'])->name('team.skip');
    });

    Route::middleware([$guards(OnboardingStep::Preferences), 'auth'])->group(function () {
        Route::get('preferences', [PreferencesController::class, 'show'])->name('preferences');
        Route::post('preferences', [PreferencesController::class, 'store'])->name('preferences.store');
    });

    Route::middleware([$guards(OnboardingStep::Completed), 'auth'])->group(function () {
        Route::get('complete', [CompleteController::class, 'show'])->name('complete');
        Route::post('complete', [CompleteController::class, 'store'])->name('complete.store');
    });
});
