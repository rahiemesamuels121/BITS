<?php

use App\Http\Controllers\Auth\GpaAccountController;
use App\Http\Controllers\GpaPublicController;
use App\Http\Controllers\GpaWorkAndTravelController;
use App\Http\Controllers\MemberServiceController;
use App\Http\Controllers\WorkTravelDocumentController;
use App\Http\Middleware\EnsureMemberProfileIsComplete;
use App\Http\Middleware\RequireGpaAccount;
use Illuminate\Support\Facades\Route;

Route::get('/', [GpaPublicController::class, 'home'])->name('home');

Route::name('gpa.')->group(function () {
    Route::view('/who-we-are', 'gpa.about')->name('about');
    Route::view('/contact-us', 'gpa.contact')->name('contact');
    Route::get('/our-services', [GpaPublicController::class, 'services'])->name('services');
    Route::get('/service-details/{service}', [GpaPublicController::class, 'service'])->whereNumber('service')->name('service');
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
        Route::get('/gpa/work-and-travel', [GpaAccountController::class, 'workTravel'])->middleware(RequireGpaAccount::class)->name('work-travel');
        Route::get('/gpa/programmes', [GpaAccountController::class, 'programs'])->middleware(RequireGpaAccount::class)->name('programs');
        Route::get('/gpa/services', [MemberServiceController::class, 'index'])->middleware(RequireGpaAccount::class)->name('services');
        Route::get('/gpa/work-and-travel/application', [GpaWorkAndTravelController::class, 'memberApplication'])->middleware(RequireGpaAccount::class)->name('travel-application');
        Route::get('/gpa/profile', [GpaAccountController::class, 'profile'])->middleware(RequireGpaAccount::class)->name('profile');
        Route::patch('/gpa/profile', [GpaAccountController::class, 'updateProfile'])->middleware([RequireGpaAccount::class, 'throttle:10,1,gpa-profile'])->name('profile.update');
    });

    Route::middleware(RequireGpaAccount::class)->name('service-registration.')->group(function () {
        Route::get('/service-registration/{service}', [MemberServiceController::class, 'create'])->whereNumber('service')->name('create');
        Route::post('/service-registration/{service}', [MemberServiceController::class, 'store'])->whereNumber('service')->middleware('throttle:10,1,gpa-service-enrollment')->name('store');
    });

    Route::middleware([RequireGpaAccount::class, EnsureMemberProfileIsComplete::class])->name('program-registration.')->group(function () {
        Route::get('/program-registration', [GpaPublicController::class, 'registration'])->name('create');
        Route::post('/programs/register', [GpaPublicController::class, 'enroll'])->middleware('throttle:10,1,gpa-enrollment')->name('store');
    });

    Route::name('travel.')->group(function () {
        Route::view('/work-and-travel/information', 'gpa.travel-information')->name('information');
        Route::get('/work-and-travel-registration', [GpaWorkAndTravelController::class, 'create'])->name('create');
        Route::middleware(RequireGpaAccount::class)->group(function () {
            Route::post('/work-and-travel/register', [GpaWorkAndTravelController::class, 'register'])->middleware([EnsureMemberProfileIsComplete::class, 'throttle:10,1,gpa-travel-registration'])->name('register');
            Route::get('/work-and-travel/start', [GpaWorkAndTravelController::class, 'start'])->name('start');
            Route::post('/work-and-travel-registration', [GpaWorkAndTravelController::class, 'store'])->middleware('throttle:10,1,gpa-work-and-travel')->name('store');
            Route::get('/work-and-travel/{application}/documents', [WorkTravelDocumentController::class, 'index'])->name('documents');
            Route::post('/work-and-travel/{application}/documents', [WorkTravelDocumentController::class, 'store'])->middleware('throttle:10,1,work-travel-documents')->name('documents.store');
            Route::get('/work-and-travel/{application}/documents/{document}/file', [WorkTravelDocumentController::class, 'file'])->name('documents.file');
            Route::get('/work-and-travel/{application}/payment-receipt', [WorkTravelDocumentController::class, 'receipt'])->name('documents.receipt');
            Route::get('/dashboard/work-and-travel', [GpaWorkAndTravelController::class, 'progress'])->name('progress');
        });
        Route::middleware(RequireGpaAccount::class)->group(function () {
            Route::get('/workandtravel-application-readonly', [GpaWorkAndTravelController::class, 'review'])->name('review');
            Route::get('/workandtravel-application-readonly/pdf', [GpaWorkAndTravelController::class, 'download'])->name('download');
        });
    });
});
