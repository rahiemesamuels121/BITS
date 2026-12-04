<?php

use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\AdminWorkTravelController;
use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Forms\FormOptionSourceController;
use App\Http\Controllers\LoanApplicationController;
use App\Http\Middleware\RequireAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminSessionController::class, 'create'])->name('admin.login');
    Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:login')->name('admin.login.store');

    Route::middleware(RequireAdmin::class)->group(function () {
        Route::redirect('/', '/admin/dashboard');
        Route::prefix('content/{type}')->whereIn('type', ['programmes', 'articles', 'testimonials'])->group(function () {
            Route::get('/', [AdminContentController::class, 'index'])->name('admin.content.index');
            Route::post('/', [AdminContentController::class, 'store'])->name('admin.content.store');
            Route::get('/{record}/edit', [AdminContentController::class, 'edit'])->whereNumber('record')->name('admin.content.edit');
            Route::patch('/{record}', [AdminContentController::class, 'update'])->whereNumber('record')->name('admin.content.update');
        });
        Route::get('/work-and-travel', [AdminWorkTravelController::class, 'index'])->name('admin.travel.index');
        Route::get('/work-and-travel/{application}', [AdminWorkTravelController::class, 'show'])->name('admin.travel.show');
        Route::patch('/work-and-travel/{application}', [AdminWorkTravelController::class, 'update'])->name('admin.travel.update');
        Route::get('/work-and-travel/{application}/receipt', [AdminWorkTravelController::class, 'receipt'])->name('admin.travel.receipt');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
        Route::post('/logout', [AdminSessionController::class, 'destroy'])->name('admin.logout');
        Route::resource('contracts', ContractController::class)->except('show');
        Route::prefix('clients')->name('clients.')->group(function () {
            Route::get('/', [ClientController::class, 'index'])->name('index');
            Route::get('/create', [ClientController::class, 'create'])->name('create');
            Route::post('/', [ClientController::class, 'store'])->name('store');
            Route::get('/{client}/edit', [ClientController::class, 'edit'])->name('edit');
            Route::put('/{client}', [ClientController::class, 'update'])->name('update');
            Route::delete('/{client}', [ClientController::class, 'destroy'])->name('destroy');
            Route::patch('/{client}/status', [ClientController::class, 'updateStatus'])->name('status');
        });
        Route::post('/form-option-sources', FormOptionSourceController::class)->name('forms.option-sources');
        Route::get('/loan-review', [LoanApplicationController::class, 'index'])->name('loans.index');
        Route::get('/loan-review/{reference}', [LoanApplicationController::class, 'show'])->whereUlid('reference')->name('loans.show');
    });
});
