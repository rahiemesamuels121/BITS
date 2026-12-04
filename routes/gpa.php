<?php

use App\Http\Controllers\Auth\GpaAccountController;
use App\Http\Controllers\GpaPublicController;
use App\Http\Controllers\GpaWorkAndTravelController;
use App\Http\Middleware\RequireGpaAccount;
use Illuminate\Support\Facades\Route;

Route::get('/', [GpaPublicController::class, 'home'])->name('home');

Route::name('gpa.')->group(function () {
    Route::view('/who-we-are', 'gpa.about')->name('about');
    Route::view('/contact-us', 'gpa.contact')->name('contact');
    Route::get('/our-services', [GpaPublicController::class, 'services'])->name('services');
    Route::view('/certificate', 'gpa.certificate')->name('certificate');
    Route::get('/our-programs', [GpaPublicController::class, 'programs'])->name('programs');
    Route::get('/program-details/{program}', [GpaPublicController::class, 'program'])->whereNumber('program')->name('program');
    Route::view('/not-found', 'gpa.not-found', [], 404)->name('not-found');

    Route::name('account.')->group(function () {
        Route::get('/gpa/login', [GpaAccountController::class, 'login'])->name('login');
        Route::post('/gpa/login', [GpaAccountController::class, 'authenticate'])->middleware('throttle:10,1,gpa-login')->name('authenticate');
        Route::get('/register', [GpaAccountController::class, 'registration'])->name('register');
        Route::post('/register', [GpaAccountController::class, 'store'])->middleware('throttle:10,1,gpa-registration')->middleware('guest')->name('store');
        Route::view('/verify-email', 'gpa.verify-email')->name('verify-email');
        Route::view('/forgot-password', 'gpa.not-found', [], 404)->name('forgot-password');
        Route::post('/gpa/logout', [GpaAccountController::class, 'logout'])->name('logout');
        Route::get('/gpa/dashboard', [GpaAccountController::class, 'dashboard'])->middleware(RequireGpaAccount::class)->name('dashboard');
        Route::get('/gpa/programmes', [GpaAccountController::class, 'programs'])->middleware(RequireGpaAccount::class)->name('programs');
    });

    Route::middleware(RequireGpaAccount::class)->name('program-registration.')->group(function () {
        Route::get('/program-registration', [GpaPublicController::class, 'registration'])->name('create');
        Route::post('/programs/register', [GpaPublicController::class, 'enroll'])->middleware('throttle:10,1,gpa-enrollment')->name('store');
    });

    Route::name('travel.')->group(function () {
        Route::view('/work-and-travel/information', 'gpa.travel-information')->name('information');
        Route::get('/work-and-travel-registration', [GpaWorkAndTravelController::class, 'create'])->name('create');
        Route::middleware(RequireGpaAccount::class)->group(function () {
            Route::get('/work-and-travel/start', [GpaWorkAndTravelController::class, 'start'])->name('start');
            Route::post('/work-and-travel-registration', [GpaWorkAndTravelController::class, 'store'])->middleware('throttle:10,1,gpa-work-and-travel')->name('store');
            Route::get('/dashboard/work-and-travel', [GpaWorkAndTravelController::class, 'progress'])->name('progress');
        });
        Route::middleware(RequireGpaAccount::class)->group(function () {
            Route::get('/workandtravel-application-readonly', [GpaWorkAndTravelController::class, 'review'])->name('review');
            Route::get('/workandtravel-application-readonly/pdf', [GpaWorkAndTravelController::class, 'download'])->name('download');
        });
    });
});
