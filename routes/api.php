<?php

use App\Http\Controllers\Api\PublicCmsController;
use Illuminate\Support\Facades\Route;

Route::prefix('public')->name('api.public.')->group(function () {
    Route::get('/overview', [PublicCmsController::class, 'overview'])->name('overview');
    Route::get('/profile', [PublicCmsController::class, 'profile'])->name('profile');
    Route::get('/products', [PublicCmsController::class, 'products'])->name('products');
    Route::get('/outlets', [PublicCmsController::class, 'outlets'])->name('outlets');
    Route::get('/promos', [PublicCmsController::class, 'promos'])->name('promos');
    Route::get('/announcements', [PublicCmsController::class, 'announcements'])->name('announcements');
});
