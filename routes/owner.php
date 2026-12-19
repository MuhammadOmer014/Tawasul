<?php

use App\Http\Controllers\Company\BookingController as CompanyBookingController;
use App\Http\Controllers\Company\DepartmentController;
use App\Http\Controllers\Company\SettingsController as CompanySettingsController;
use App\Http\Controllers\Company\TeamController;
use App\Http\Controllers\Owner\CommunityController;
use App\Http\Controllers\Owner\ConnectorController;
use App\Http\Controllers\Owner\EngagementController;
use App\Http\Controllers\Owner\OfferingController;
use App\Http\Controllers\Owner\OrderController;
use App\Http\Controllers\Owner\PageContentController;
use App\Http\Controllers\Owner\PostController;
use App\Http\Controllers\Owner\ProfileController;
use App\Http\Controllers\Owner\ProfilePartController;
use App\Http\Middleware\EnsureManagesCompany;
use App\Http\Middleware\EnsureOnboardingIsComplete;
use Illuminate\Support\Facades\Route;

// Everything a card owner manages about their own account. Scoped to the
// signed-in user inside each controller, so an id from another account is a
// 403 rather than someone else's data.
Route::middleware(['auth', 'verified', EnsureOnboardingIsComplete::class])
    ->prefix('my')
    ->name('owner.')
    ->group(function () {
        Route::get('profiles', [ProfileController::class, 'index'])->name('profiles.index');
        Route::post('profiles', [ProfileController::class, 'store'])->name('profiles.store');
        Route::get('profiles/{profile}', [ProfileController::class, 'edit'])->name('profiles.edit');
        Route::patch('profiles/{profile}', [ProfileController::class, 'update'])->name('profiles.update');
        Route::post('profiles/{profile}/image', [ProfileController::class, 'updateImage'])->name('profiles.image');
        Route::post('profiles/{profile}/avatar', [ProfileController::class, 'updateAvatar'])->name('profiles.avatar');
        Route::post('profiles/{profile}/cover', [ProfileController::class, 'updateCover'])->name('profiles.cover');
        Route::post('profiles/{profile}/current', [ProfileController::class, 'makeCurrent'])->name('profiles.current');
        Route::delete('profiles/{profile}', [ProfileController::class, 'destroy'])->name('profiles.destroy');

        Route::post('profiles/{profile}/links', [ProfilePartController::class, 'storeLink'])->name('profiles.links.store');
        Route::delete('profiles/{profile}/links/{link}', [ProfilePartController::class, 'destroyLink'])->name('profiles.links.destroy');

        Route::post('profiles/{profile}/contacts', [ProfilePartController::class, 'storeContact'])->name('profiles.contacts.store');
        Route::delete('profiles/{profile}/contacts/{contact}', [ProfilePartController::class, 'destroyContact'])->name('profiles.contacts.destroy');

        Route::put('profiles/{profile}/hours', [ProfilePartController::class, 'updateHours'])->name('profiles.hours.update');
        Route::post('profiles/{profile}/media', [ProfilePartController::class, 'storeMedium'])->name('profiles.media.store');
        Route::delete('profiles/{profile}/media/{medium}', [ProfilePartController::class, 'destroyMedium'])->name('profiles.media.destroy');

        Route::get('posts', [PostController::class, 'index'])->name('posts.index');
        Route::post('posts', [PostController::class, 'storePost'])->name('posts.store');
        Route::delete('posts/{post}', [PostController::class, 'destroyPost'])->name('posts.destroy');
        Route::post('stories', [PostController::class, 'storeStory'])->name('stories.store');
        Route::delete('stories/{story}', [PostController::class, 'destroyStory'])->name('stories.destroy');
        Route::post('comments/{comment}/toggle', [PostController::class, 'toggleComment'])->name('comments.toggle');
        Route::delete('comments/{comment}', [PostController::class, 'destroyComment'])->name('comments.destroy');

        Route::get('appointments', [EngagementController::class, 'appointments'])->name('appointments.index');
        Route::patch('appointments/{appointment}', [EngagementController::class, 'updateAppointment'])->name('appointments.update');
        Route::post('appointments/{appointment}/remind', [EngagementController::class, 'remindAppointment'])
            ->middleware('throttle:10,1')
            ->name('appointments.remind');

        Route::get('polls', [EngagementController::class, 'polls'])->name('polls.index');
        Route::post('polls', [EngagementController::class, 'storePoll'])->name('polls.store');
        Route::post('polls/{poll}/toggle', [EngagementController::class, 'togglePoll'])->name('polls.toggle');
        Route::post('polls/{poll}/close', [EngagementController::class, 'closePoll'])->name('polls.close');
        Route::delete('polls/{poll}', [EngagementController::class, 'destroyPoll'])->name('polls.destroy');

        Route::get('reviews', [EngagementController::class, 'reviews'])->name('reviews.index');
        Route::post('reviews/{review}/toggle', [EngagementController::class, 'toggleReview'])->name('reviews.toggle');
        Route::post('reviews/{review}/respond', [EngagementController::class, 'respondToReview'])->name('reviews.respond');

        Route::get('inquiries', [EngagementController::class, 'inquiries'])->name('inquiries.index');

        Route::get('connectors', [ConnectorController::class, 'index'])->name('connectors.index');
        Route::get('connectors/google/callback', [ConnectorController::class, 'googleCallback'])->name('connectors.google.callback');
        Route::get('connectors/google/{provider}', [ConnectorController::class, 'googleRedirect'])->name('connectors.google.redirect');
        Route::post('connectors/{provider}', [ConnectorController::class, 'store'])->name('connectors.store');
        Route::patch('connectors/{provider}', [ConnectorController::class, 'update'])->name('connectors.update');
        Route::post('connectors/{provider}/test', [ConnectorController::class, 'test'])
            ->middleware('throttle:10,1')
            ->name('connectors.test');
        Route::delete('connectors/{provider}', [ConnectorController::class, 'destroy'])->name('connectors.destroy');

        Route::get('pages', [CommunityController::class, 'pages'])->name('pages.index');
        Route::post('pages', [CommunityController::class, 'storePage'])->name('pages.store');
        Route::patch('pages/{page}', [CommunityController::class, 'updatePage'])->name('pages.update');
        Route::delete('pages/{page}', [CommunityController::class, 'destroyPage'])->name('pages.destroy');
        Route::get('pages/{page}', [PageContentController::class, 'edit'])->name('pages.edit');
        Route::post('pages/{page}/images', [PageContentController::class, 'updateImages'])->name('pages.images');
        Route::post('pages/{page}/posts', [PageContentController::class, 'storePost'])->name('pages.posts.store');
        Route::delete('pages/{page}/posts/{post}', [PageContentController::class, 'destroyPost'])->name('pages.posts.destroy');

        Route::get('shop', [OfferingController::class, 'index'])->name('shop.index');
        Route::post('shop', [OfferingController::class, 'store'])->name('shop.store');
        Route::post('shop/{offering}', [OfferingController::class, 'update'])->name('shop.update');
        Route::delete('shop/{offering}', [OfferingController::class, 'destroy'])->name('shop.destroy');

        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::patch('orders/{order}', [OrderController::class, 'update'])->name('orders.update');

        Route::get('groups', [CommunityController::class, 'groups'])->name('groups.index');
        Route::post('groups', [CommunityController::class, 'storeGroup'])->name('groups.store');
        Route::post('groups/{group}/members', [CommunityController::class, 'addGroupMember'])->name('groups.members.store');
        Route::delete('groups/{group}/members/{member}', [CommunityController::class, 'removeGroupMember'])->name('groups.members.destroy');
        Route::delete('groups/{group}', [CommunityController::class, 'destroyGroup'])->name('groups.destroy');
    });

// The people who run a company's team: its owner and its admins.
Route::middleware(['auth', 'verified', EnsureManagesCompany::class])
    ->prefix('company')
    ->name('company.')
    ->group(function () {
        Route::get('team', [TeamController::class, 'index'])->name('team.index');
        Route::post('team', [TeamController::class, 'store'])->name('team.store');
        Route::post('team/bulk', [TeamController::class, 'storeMany'])
            ->middleware('throttle:10,1')
            ->name('team.bulk');
        Route::patch('team/{member}', [TeamController::class, 'update'])->name('team.update');
        Route::delete('team/{member}', [TeamController::class, 'destroy'])->name('team.destroy');
        Route::post('team/{member}/invite', [TeamController::class, 'resendInvite'])
            ->middleware('throttle:10,1')
            ->name('team.invite');
        Route::post('team/{member}/block', [TeamController::class, 'block'])->name('team.block');
        Route::post('team/{member}/unblock', [TeamController::class, 'unblock'])->name('team.unblock');

        Route::patch('cards/{profile}', [TeamController::class, 'updateProfile'])->name('cards.update');
        Route::post('cards/{profile}/toggle', [TeamController::class, 'toggleProfile'])->name('cards.toggle');

        Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::patch('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
        Route::delete('departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');
        Route::put('departments/{department}/hours', [DepartmentController::class, 'updateHours'])->name('departments.hours');

        Route::get('bookings', [CompanyBookingController::class, 'index'])->name('bookings.index');
        Route::patch('bookings/{appointment}', [CompanyBookingController::class, 'update'])->name('bookings.update');
        Route::post('bookings/{appointment}/remind', [CompanyBookingController::class, 'remind'])
            ->middleware('throttle:10,1')
            ->name('bookings.remind');

        Route::get('settings', [CompanySettingsController::class, 'edit'])->name('settings.edit');
        Route::patch('settings', [CompanySettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/logo', [CompanySettingsController::class, 'updateLogo'])->name('settings.logo');
    });
