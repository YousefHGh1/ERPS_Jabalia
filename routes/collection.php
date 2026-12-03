<?php

use App\Http\Controllers\CollectionController;
use App\Http\Controllers\CollectionDashboardController;
use App\Http\Controllers\CollectionDiscountRuleController;
use App\Http\Controllers\CollectionReportController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', \App\Http\Middleware\EagerLoadAuthUser::class])->prefix('collection')->name('collection.')->group(function () {
    Route::get('/', [CollectionController::class, 'index'])->middleware('can:collection.view')->name('index');
    Route::get('/dashboard', [CollectionDashboardController::class, 'index'])->middleware('can:collection.view')->name('dashboard');
    Route::get('/approvals', [CollectionController::class, 'pendingApprovals'])->name('approvals');
    Route::post('/payments/{payment}/approve', [CollectionController::class, 'approve'])->name('payments.approve');
    Route::post('/payments/{payment}/reject', [CollectionController::class, 'reject'])->name('payments.reject');
    Route::post('/payments/{payment}/cancel', [CollectionController::class, 'cancelPayment'])->name('payments.cancel');
    Route::get('/payments/{payment}/receipt', [CollectionController::class, 'receipt'])->name('receipt');
    Route::get('/reports', [CollectionReportController::class, 'index'])->middleware('can:collection.view_reports')->name('reports');
    Route::post('/reports/export', [CollectionReportController::class, 'export'])->middleware('can:collection.view_reports')->name('reports.export');
    Route::get('/reports/exports/{export}/download', [CollectionReportController::class, 'download'])->middleware('can:collection.view_reports')->name('reports.exports.download');
    Route::get('/discount-rules', [CollectionDiscountRuleController::class, 'index'])->middleware('can:collection.manage_discounts')->name('discount-rules.index');
    Route::get('/discount-rules/create', [CollectionDiscountRuleController::class, 'create'])->middleware('can:collection.manage_discounts')->name('discount-rules.create');
    Route::post('/discount-rules', [CollectionDiscountRuleController::class, 'store'])->middleware('can:collection.manage_discounts')->name('discount-rules.store');
    Route::get('/discount-rules/{discountRule}/edit', [CollectionDiscountRuleController::class, 'edit'])->middleware('can:collection.manage_discounts')->name('discount-rules.edit');
    Route::put('/discount-rules/{discountRule}', [CollectionDiscountRuleController::class, 'update'])->middleware('can:collection.manage_discounts')->name('discount-rules.update');
    Route::post('/discount-rules/{discountRule}/toggle', [CollectionDiscountRuleController::class, 'toggle'])->middleware('can:collection.manage_discounts')->name('discount-rules.toggle');
    Route::get('/{mokalaf}', [CollectionController::class, 'show'])->middleware('can:collection.view')->name('show');
    Route::put('/{mokalaf}/identifiers', [CollectionController::class, 'updateIdentifiers'])->name('identifiers.update');
    Route::post('/{mokalaf}/charges', [CollectionController::class, 'storeCharge'])->name('charges.store');
    Route::post('/{mokalaf}/preview-discount', [CollectionController::class, 'previewDiscount'])->name('preview-discount');
    Route::get('/{mokalaf}/available-discounts', [CollectionController::class, 'getAvailableDiscounts'])->name('available-discounts');
    Route::post('/{mokalaf}/payments', [CollectionController::class, 'storePayment'])->name('payments.store');
});
