<?php

use App\Http\Controllers\Api\DeployHookController;
use App\Http\Controllers\Api\EmployeeDiscountApiController;
use App\Http\Controllers\Api\KantorBridgeController;
use App\Http\Controllers\Api\MembershipApiController;
use App\Http\Controllers\Api\PresensiBridgeController;
use App\Http\Controllers\Api\PublicCmsController;
use App\Http\Controllers\Api\VoucherApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('api.public.')->group(function () {
    Route::get('/overview', [PublicCmsController::class, 'overview'])->name('overview');
    Route::get('/profile', [PublicCmsController::class, 'profile'])->name('profile');
    Route::get('/products', [PublicCmsController::class, 'products'])->name('products');
    Route::get('/outlets', [PublicCmsController::class, 'outlets'])->name('outlets');
    Route::get('/promos', [PublicCmsController::class, 'promos'])->name('promos');
    Route::get('/announcements', [PublicCmsController::class, 'announcements'])->name('announcements');
});

Route::prefix('presensi-bridge')->name('api.presensi-bridge.')->group(function () {
    Route::get('/health', [PresensiBridgeController::class, 'health'])->name('health');
    Route::match(['get', 'post'], '/query', [PresensiBridgeController::class, 'query'])->name('query');
});

Route::prefix('kantor-bridge')->name('api.kantor-bridge.')->group(function () {
    Route::get('/health', [KantorBridgeController::class, 'health'])->name('health');
    Route::match(['get', 'post'], '/query', [KantorBridgeController::class, 'query'])->name('query');
});

Route::post('/deploy/migrate', [DeployHookController::class, 'migrate'])->name('api.deploy.migrate');

Route::prefix('membership')->name('api.membership.')->group(function () {
    Route::get('/lookup', [MembershipApiController::class, 'lookup'])->name('lookup');
    Route::post('/transactions', [MembershipApiController::class, 'recordTransaction'])->name('transactions.store');
    Route::delete('/transactions', [MembershipApiController::class, 'deleteTransaction'])->name('transactions.destroy');
});

Route::prefix('voucher')->name('api.voucher.')->group(function () {
    Route::match(['get', 'post'], '/check', [VoucherApiController::class, 'check'])->name('check');
    Route::post('/redeem', [VoucherApiController::class, 'redeem'])->name('redeem');
    Route::delete('/redeem', [VoucherApiController::class, 'cancelRedeem'])->name('redeem.destroy');
});

Route::prefix('employee-discount')->name('api.employee-discount.')->group(function () {
    Route::match(['get', 'post'], '/check', [EmployeeDiscountApiController::class, 'check'])->name('check');
    Route::post('/redeem', [EmployeeDiscountApiController::class, 'redeem'])->name('redeem');
    Route::delete('/redeem', [EmployeeDiscountApiController::class, 'cancelRedeem'])->name('redeem.destroy');
});
