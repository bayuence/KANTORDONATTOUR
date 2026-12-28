<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DocumentController;
use App\Http\Controllers\Admin\KasirMonitorController;
use App\Http\Controllers\Admin\LiveVersionController;
use App\Http\Controllers\Admin\PresensiMonitorController;
use App\Http\Controllers\Admin\WebCmsController;
use App\Http\Controllers\Api\PresensiBridgeController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::match(['get', 'post'], '/presensi-bridge/query', [PresensiBridgeController::class, 'query'])
    ->withoutMiddleware([VerifyCsrfToken::class]);

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::get('/login/suggest', [LoginController::class, 'suggestNames'])->name('login.suggest');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [LoginController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'admin'])
    ->prefix('kantor')
    ->name('admin.')
    ->group(function () {
        Route::get('/live-version', LiveVersionController::class)->name('live-version');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Website Monitoring (donattour.com)
        Route::get('/website', [WebCmsController::class, 'index'])->name('cms.index');
        Route::get('/website/preview', [WebCmsController::class, 'previewSite'])->name('cms.preview');
        Route::put('/website/profile', [WebCmsController::class, 'updateProfile'])->name('cms.profile.update');
        Route::post('/website/products', [WebCmsController::class, 'storeProduct'])->name('cms.products.store');
        Route::delete('/website/products/{product}', [WebCmsController::class, 'destroyProduct'])->name('cms.products.destroy');
        Route::post('/website/outlets', [WebCmsController::class, 'storeOutlet'])->name('cms.outlets.store');
        Route::delete('/website/outlets/{outlet}', [WebCmsController::class, 'destroyOutlet'])->name('cms.outlets.destroy');
        Route::post('/website/promos', [WebCmsController::class, 'storePromo'])->name('cms.promos.store');
        Route::delete('/website/promos/{promo}', [WebCmsController::class, 'destroyPromo'])->name('cms.promos.destroy');
        Route::post('/website/announcements', [WebCmsController::class, 'storeAnnouncement'])->name('cms.announcements.store');
        Route::delete('/website/announcements/{announcement}', [WebCmsController::class, 'destroyAnnouncement'])->name('cms.announcements.destroy');

        // Presensi Monitoring
        Route::get('/presensi', [PresensiMonitorController::class, 'index'])->name('presensi.index');
        Route::get('/presensi/foto/{type}/{id}', [PresensiMonitorController::class, 'photo'])->name('presensi.photo');

        // Sub-Bisnis Placeholder (Donattour, Serba Baking & Ayam Goreng Bawang Putih)
        Route::get('/bisnis/{unit}', function (string $unit) {
            $titles = [
                'donattour' => 'Donattour',
                'serba-baking' => 'Serba Baking',
                'ayam-goreng-bawang-putih' => 'Ayam Goreng Bawang Putih',
            ];
            $title = $titles[$unit];

            return view('admin.kasir.placeholder', [
                'unitTitle' => $title,
                'unitBreadcrumb' => $title,
                'unitSlug' => $unit,
            ]);
        })->whereIn('unit', ['donattour', 'serba-baking', 'ayam-goreng-bawang-putih'])->name('bisnis.unit');

        // Kasir Monitoring
        Route::get('/kasir', [KasirMonitorController::class, 'index'])->name('kasir.index');
        Route::get('/kasir/unit/{unit}', [KasirMonitorController::class, 'unit'])
            ->whereIn('unit', ['donattour', 'serba-baking', 'ayam-goreng-bawang-putih'])
            ->name('kasir.unit');
        Route::post('/kasir/sales', [KasirMonitorController::class, 'storeSale'])->name('kasir.sales.store');
        Route::post('/kasir/sync', [KasirMonitorController::class, 'syncApi'])->name('kasir.sync');

        // Enterprise File Manager
        Route::get('/dokumen', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('/dokumen/folders', [DocumentController::class, 'storeFolder'])->name('documents.folders.store');
        Route::post('/dokumen/upload', [DocumentController::class, 'upload'])->name('documents.upload');
        Route::get('/dokumen/{file}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::get('/dokumen/{file}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
        Route::delete('/dokumen/{file}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        // Kelola Akun & Admin Management
        Route::get('/akun', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/akun', [AdminUserController::class, 'store'])->name('users.store');
        Route::put('/akun/{admin}', [AdminUserController::class, 'update'])->name('users.update');
        Route::patch('/akun/{admin}/toggle', [AdminUserController::class, 'toggleStatus'])->name('users.toggle');
        Route::delete('/akun/{admin}', [AdminUserController::class, 'destroy'])->name('users.destroy');
        Route::post('/akun/karyawan', [AdminUserController::class, 'storeEmployee'])->name('users.employees.store');
        Route::put('/akun/karyawan/{id}', [AdminUserController::class, 'updateEmployee'])->name('users.employees.update');
        Route::delete('/akun/karyawan/{id}', [AdminUserController::class, 'destroyEmployee'])->name('users.employees.destroy');
    });
