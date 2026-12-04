<?php

use App\Http\Controllers\Auth\ApplicantRegistrationController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ClientSessionController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\ClientResponseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanApplicationController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/gpa.php';

Route::view('/what-we-do', 'what-we-do')->name('what-we-do');

Route::get('/loan-application/sign-up', [ApplicantRegistrationController::class, 'create'])->name('loans.signup');
Route::post('/loan-application/sign-up', [ApplicantRegistrationController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])->name('loans.register');
Route::get('/loan-application', [LoanApplicationController::class, 'create'])->middleware('auth')->name('loans.apply');
Route::post('/loan-application', [LoanApplicationController::class, 'store'])->middleware(['auth', 'throttle:form-submissions'])->name('loans.store');
Route::redirect('/forms/public/loan-application', '/loan-application');
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware('auth')
    ->name('dashboard');

Route::middleware('auth')->prefix('dashboard/responses')->name('clients.responses.')->group(function () {
    Route::get('/', [ClientResponseController::class, 'index'])->name('index');
    Route::get('/export', [ClientResponseController::class, 'index'])->name('export');
    Route::get('/{submission}', [ClientResponseController::class, 'show'])->name('show');
    Route::get('/{submission}/files/{field}', [ClientResponseController::class, 'download'])->name('file');
});

Route::get('/dashboard/account', [DashboardController::class, 'account'])->middleware('auth')->name('clients.account');
Route::get('/dashboard/my-contracts', [DashboardController::class, 'contracts'])->middleware('auth')->name('clients.contracts');

Route::get('/login', [AuthenticatedSessionController::class, 'create'])
    ->middleware('guest')
    ->name('login');
Route::middleware(['guest', 'throttle:login'])->group(function () {
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
});
Route::post('/client/login', [ClientSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])->name('client.login.store');
Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:login'])
    ->name('login.store');
Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

require __DIR__.'/forms.php';

require __DIR__.'/admin.php';
