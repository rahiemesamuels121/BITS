<?php

use App\Http\Controllers\AdminContentController;
use App\Http\Controllers\AdminWorkTravelController;
use App\Http\Controllers\Auth\AdminSessionController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Forms\FormOptionSourceController;
use App\Http\Controllers\LoanApplicationController;
use App\Http\Controllers\WorkTravelDocumentController;
use App\Http\Middleware\RequireAdmin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function () {
    Route::get('/login', [AdminSessionController::class, 'create'])->name('admin.login');
    Route::post('/login', [AdminSessionController::class, 'store'])->middleware('throttle:login')->name('admin.login.store');

    Route::middleware(RequireAdmin::class)->group(function () {
        Route::redirect('/', '/admin/dashboard');
        Route::prefix('content/{type}')->whereIn('type', ['programmes', 'services', 'articles', 'testimonials'])->group(function () {
            Route::get('/', [AdminContentController::class, 'index'])->name('admin.content.index');
            Route::get('/create', [AdminContentController::class, 'create'])->name('admin.content.create');
            Route::post('/', [AdminContentController::class, 'store'])->name('admin.content.store');
            Route::get('/{record}/edit', [AdminContentController::class, 'edit'])->whereNumber('record')->name('admin.content.edit');
            Route::get('/{record}', [AdminContentController::class, 'show'])->whereNumber('record')->whereIn('type', ['programmes', 'services'])->name('admin.content.show');
            Route::get('/{record}/applications/{application}', [AdminContentController::class, 'application'])->whereNumber(['record', 'application'])->whereIn('type', ['programmes', 'services'])->name('admin.content.application');
            Route::patch('/{record}', [AdminContentController::class, 'update'])->whereNumber('record')->name('admin.content.update');
        });
        Route::get('/work-and-travel', [AdminWorkTravelController::class, 'index'])->name('admin.travel.index');
        Route::get('/work-and-travel/{application}', [AdminWorkTravelController::class, 'show'])->name('admin.travel.show');
        Route::patch('/work-and-travel/{application}', [AdminWorkTravelController::class, 'update'])->name('admin.travel.update');
        Route::post('/work-and-travel/{application}/status', [AdminWorkTravelController::class, 'advanceStatus'])->name('admin.travel.status');
        Route::post('/work-and-travel/{application}/confirm', [AdminWorkTravelController::class, 'confirm'])->name('admin.travel.confirm');
        Route::get('/work-and-travel/{application}/documents/{document}/file', [WorkTravelDocumentController::class, 'file'])->name('admin.travel.documents.file');
        Route::get('/work-and-travel/{application}/receipt', [AdminWorkTravelController::class, 'receipt'])->name('admin.travel.receipt');
        Route::get('/work-and-travel/{application}/receipt/preview', [AdminWorkTravelController::class, 'previewReceipt'])->name('admin.travel.receipt.preview');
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
