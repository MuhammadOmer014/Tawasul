<?php

use App\Http\Controllers\ActivationController;
use App\Http\Controllers\Admin\CardController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\FormPostCallbackController;
use App\Http\Controllers\Auth\ResendVerificationController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MyBookingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PollController;
use App\Http\Controllers\PostReactionController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\StoryViewController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\VisitorAuthController;
use App\Http\Middleware\EnsureOnboardingIsComplete;
use App\Http\Middleware\UseCardLanguage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use App\Http\Controllers\Auth\EmailTwoFactorController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// A public profile, and everything a visitor can do on it.
//
// Registered twice by the loop below, once behind each door:
//
//   @{username}  the owner's handle, showing whichever profile is current.
//   P/{code}     one profile's own link (Profile::publicUrl), showing that
//                profile even when the owner has made another one current.
//                Upper-case on purpose: lower-case "p/" is a Page, and routes
//                match case-sensitively, so the two never collide.
//
// Controllers resolve the profile through App\Support\PublicProfiles, which
// knows which door the request came in by.
$publicProfile = function (): void {
    Route::get('/', [PublicProfileController::class, 'show'])->name('show');
    Route::get('vcard', [PublicProfileController::class, 'vcard'])->name('vcard');
    Route::get('directions', [PublicProfileController::class, 'directions'])->name('directions');

    Route::post('inquiry', [PublicProfileController::class, 'inquire'])
        ->middleware('throttle:10,1')
        ->name('inquiry');

    Route::post('review', [PublicProfileController::class, 'review'])
        ->middleware('throttle:10,1')
        ->name('review');

    // Counting a story view needs no account: guests are told apart by a
    // cookie (App\Support\StoryViewers).
    Route::post('stories/{story}/view', StoryViewController::class)
        ->middleware('throttle:120,1')
        ->name('story.view');

    // Reacting to a post needs an account, so a like can be held to one
    // person and survives moving to another browser.
    Route::post('posts/{post}/like', [PostReactionController::class, 'like'])
        ->middleware(['auth:visitor', 'throttle:60,1'])
        ->name('post.like');

    Route::post('posts/{post}/save', [PostReactionController::class, 'save'])
        ->middleware(['auth:visitor', 'throttle:60,1'])
        ->name('post.save');

    Route::post('posts/{post}/comment', [PublicProfileController::class, 'comment'])
        ->middleware(['auth:visitor', 'throttle:10,1'])
        ->name('comment');

    // Booking needs contact details rather than an account: sign in with a
    // social provider, or leave a name, email and number.
    // Ordering a product needs contact details, like booking, so the owner
    // can confirm and arrange payment.
    Route::post('order', [OrderController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('order');

    Route::get('book', [AppointmentController::class, 'create'])->name('book');
    Route::post('book', [AppointmentController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('book.store');

    // Results are readable by anyone; casting a vote needs an account so it
    // can be held to one per person.
    Route::get('polls', [PollController::class, 'index'])->name('polls');
    Route::get('polls/{poll}', [PollController::class, 'show'])->name('poll');
    Route::post('polls/{poll}/vote', [PollController::class, 'vote'])
        ->middleware(['auth:visitor', 'throttle:20,1'])
        ->name('poll.vote');
};

Route::prefix('@{username}')
    ->where(['username' => '[A-Za-z0-9_]+'])
    ->middleware(UseCardLanguage::class)
    ->name('profile.')
    ->group($publicProfile);

Route::prefix('P/{code}')
    ->where(['code' => '[A-Za-z0-9]+'])
    ->middleware(UseCardLanguage::class)
    ->name('profile.code.')
    ->group($publicProfile);

// Fortify's verification prompt needs a session, which is no help to someone
// who never followed the link in the first place. Throttled, since it sends
// mail on the strength of an address alone.
//
// Note that verification is not yet enforced anywhere: App\Models\User does
// not implement MustVerifyEmail, so Laravel's "verified" middleware waves
// everyone through. Sending the link works; requiring it does not.
Route::middleware('guest')->group(function () {
    Route::get('verify-email', [ResendVerificationController::class, 'create'])
        ->name('verification.resend');

    Route::post('verify-email', [ResendVerificationController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('verification.resend.store');
});

// The second step of signing in with a code sent by email. Fortify's own
// two-factor routes handle authenticator apps and recovery codes.
Route::middleware('guest')->group(function () {
    Route::post('two-factor-email-challenge', [EmailTwoFactorController::class, 'store'])
        ->middleware('throttle:two-factor')
        ->name('two-factor.email.store');

    Route::post('two-factor-email-challenge/send', [EmailTwoFactorController::class, 'send'])
        ->middleware('throttle:3,1')
        ->name('two-factor.email.send');
});

// A page as the world sees it. Following needs an owner account, since pages
// live in the same world as the dashboard rather than a card's visitors.
// A teammate's setup link, mailed when a company invites them.
Route::get('join/{token}', [TeamInviteController::class, 'show'])->name('team-invite.show');
Route::post('join/{token}', [TeamInviteController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('team-invite.store');

Route::get('p/{slug}', [PublicPageController::class, 'show'])->name('pages.show');
Route::post('p/{slug}/follow', [PublicPageController::class, 'follow'])
    ->middleware('auth')
    ->name('pages.follow');

// Claiming a card. The link proves which card, the code proves the holder, so
// the path is open to guests and to anyone already signed in.
Route::get('activate/{token}', [ActivationController::class, 'show'])->name('activation.show');
Route::post('activate/{token}', [ActivationController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('activation.store');

// Card owners signing in to their own account. Guests only: someone already
// signed in has nothing to gain here.
Route::middleware('guest')->prefix('auth')->name('social.')->group(function () {
    Route::get('{provider}', [SocialAuthController::class, 'redirect'])->name('redirect');
    Route::get('{provider}/callback', [SocialAuthController::class, 'callback'])->name('callback');
});

// Apple answers with a cross-site form POST, which carries no CSRF token and
// no session cookie; it is only bounced on to the GET callback above or below.
Route::post('auth/{provider}/callback', FormPostCallbackController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('social.callback.form-post');
Route::post('visitor/auth/{provider}/callback', FormPostCallbackController::class)
    ->withoutMiddleware(PreventRequestForgery::class)
    ->name('visitor.callback.form-post');

// Visitors sign in only to interact with a public profile; they are a separate
// guard from card owners and never enter onboarding.
Route::prefix('visitor')->name('visitor.')->group(function () {
    Route::get('auth/{provider}', [VisitorAuthController::class, 'redirect'])->name('redirect');
    Route::get('auth/{provider}/callback', [VisitorAuthController::class, 'callback'])->name('callback');
    Route::post('logout', [VisitorAuthController::class, 'logout'])->name('logout');

    // Signed out, the page offers sign-in and comes back here.
    Route::get('bookings', [MyBookingController::class, 'index'])->name('bookings');
});

// One booking, for whoever holds the signed link from its emails: a guest
// booking has no account to sign in with.
Route::middleware('signed')->group(function () {
    Route::get('bookings/{appointment}', [MyBookingController::class, 'show'])->name('bookings.show');
    Route::post('bookings/{appointment}/cancel', [MyBookingController::class, 'cancel'])
        ->middleware('throttle:10,1')
        ->name('bookings.cancel');
});

Route::middleware(['auth', 'verified', EnsureOnboardingIsComplete::class])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

// Running the platform itself. Nothing here is reachable without the role, so
// the guard sits on the group rather than on each route.
Route::middleware(['auth', 'role:super_admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');

        Route::get('cards', [CardController::class, 'index'])->name('cards.index');
        Route::post('cards', [CardController::class, 'store'])->name('cards.store');
        Route::get('cards/{card}', [CardController::class, 'show'])->name('cards.show');
        Route::post('cards/{card}/resend', [CardController::class, 'resend'])->name('cards.resend');
        Route::post('cards/{card}/block', [CardController::class, 'block'])->name('cards.block');
        Route::post('cards/{card}/unblock', [CardController::class, 'unblock'])->name('cards.unblock');
        Route::post('cards/{card}/profiles', [CardController::class, 'storeProfile'])->name('cards.profiles.store');

        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/role', [UserController::class, 'updateRole'])->name('users.role');
        Route::post('users/{user}/block', [UserController::class, 'block'])->name('users.block');
        Route::post('users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');

        Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
        Route::patch('companies/{company}', [CompanyController::class, 'update'])->name('companies.update');

        Route::get('profiles', [AdminProfileController::class, 'index'])->name('profiles.index');
        Route::post('profiles/{profile}/toggle', [AdminProfileController::class, 'toggle'])->name('profiles.toggle');

        Route::get('settings', [AdminSettingsController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [AdminSettingsController::class, 'update'])->name('settings.update');
    });

// Anyone may choose the language they see, signed in or not.
Route::put('locale', [LocaleController::class, 'update'])->name('locale.update');

require __DIR__.'/onboarding.php';
require __DIR__.'/owner.php';
require __DIR__.'/settings.php';
