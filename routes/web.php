<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\KasirMonitorController;
use App\Http\Controllers\Admin\PresensiMonitorController;
use App\Http\Controllers\Admin\WebCmsController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::get('/login/suggest', [LoginController::class, 'suggestNames'])->name('login.suggest');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Presensi Monitoring
        Route::get('/presensi', [PresensiMonitorController::class, 'index'])->name('presensi.index');

        // Kasir / POS Monitoring
        Route::get('/kasir', [KasirMonitorController::class, 'index'])->name('kasir.index');
        Route::post('/kasir/sales', [KasirMonitorController::class, 'storeSale'])->name('kasir.sales.store');
        Route::post('/kasir/sync', [KasirMonitorController::class, 'syncApi'])->name('kasir.sync');

        // Website CMS (donattour.com)
        Route::get('/cms', [WebCmsController::class, 'index'])->name('cms.index');
        Route::put('/cms/profile', [WebCmsController::class, 'updateProfile'])->name('cms.profile.update');
        Route::post('/cms/products', [WebCmsController::class, 'storeProduct'])->name('cms.products.store');
        Route::delete('/cms/products/{product}', [WebCmsController::class, 'destroyProduct'])->name('cms.products.destroy');
        Route::post('/cms/outlets', [WebCmsController::class, 'storeOutlet'])->name('cms.outlets.store');
        Route::delete('/cms/outlets/{outlet}', [WebCmsController::class, 'destroyOutlet'])->name('cms.outlets.destroy');
        Route::post('/cms/promos', [WebCmsController::class, 'storePromo'])->name('cms.promos.store');
        Route::delete('/cms/promos/{promo}', [WebCmsController::class, 'destroyPromo'])->name('cms.promos.destroy');
        Route::post('/cms/announcements', [WebCmsController::class, 'storeAnnouncement'])->name('cms.announcements.store');
        Route::delete('/cms/announcements/{announcement}', [WebCmsController::class, 'destroyAnnouncement'])->name('cms.announcements.destroy');

        // Enterprise File Manager
        Route::get('/documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/documents/folders', [DocumentController::class, 'storeFolder'])->name('documents.folders.store');
        Route::post('/documents/upload', [DocumentController::class, 'upload'])->name('documents.upload');
        Route::get('/documents/{file}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::get('/documents/{file}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
        Route::delete('/documents/{file}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        // Admin User Management
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/users/{admin}/toggle', [AdminUserController::class, 'toggleStatus'])->name('users.toggle');
    });
