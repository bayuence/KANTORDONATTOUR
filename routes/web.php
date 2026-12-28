<?php

use App\Http\Controllers\Admin\Executive\DashboardController;
use App\Http\Controllers\Admin\KantorTataKelola\FileDokumen\DocumentController;
use App\Http\Controllers\Admin\KantorTataKelola\KelolaAkun\AdminUserController;
use App\Http\Controllers\Admin\KantorTataKelola\TerimaLaporan\LaporanKehadiranController;
use App\Http\Controllers\Admin\LiveVersionController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\AyamGorengBawangPutihController;
use App\Http\Controllers\Admin\SubBisnis\Donattour\DonattourController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\FotoPresensiController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\IzinController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\JadwalController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\KontenController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\LaporanHarianController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\LaporkanKehadiranKantorController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\LemburController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\MasterDataController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\RekapBulananController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\RingkasanKehadiranController;
use App\Http\Controllers\Admin\SubBisnis\Kehadiran\SuntikPresensiController;
use App\Http\Controllers\Admin\SubBisnis\MonitoringKasir\KasirMonitorController;
use App\Http\Controllers\Admin\SubBisnis\SerbaBaking\SerbaBakingController;
use App\Http\Controllers\Admin\SubBisnis\Website\WebCmsController;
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

        // Kehadiran & Presensi (Sub-Menu Admin)
        Route::prefix('presensi')->name('presensi.')->group(function () {
            Route::get('/', [RingkasanKehadiranController::class, 'index'])->name('index');
            Route::get('/foto/{type}/{id}', [RingkasanKehadiranController::class, 'photo'])
                ->whereIn('type', ['attendance', 'leave'])
                ->name('photo');

            Route::get('/suntik', [SuntikPresensiController::class, 'index'])->name('suntik');
            Route::post('/suntik', [SuntikPresensiController::class, 'store'])->name('suntik.store');

            Route::get('/laporan-harian', [LaporanHarianController::class, 'index'])->name('laporan-harian');

            Route::get('/rekap-bulanan', [RekapBulananController::class, 'index'])->name('rekap-bulanan');
            Route::get('/rekap-bulanan/export', [RekapBulananController::class, 'export'])->name('rekap-bulanan.export');

            Route::get('/jadwal', [JadwalController::class, 'index'])->name('jadwal');
            Route::post('/jadwal', [JadwalController::class, 'store'])->name('jadwal.store');
            Route::delete('/jadwal/{id}', [JadwalController::class, 'destroy'])->name('jadwal.destroy');
            Route::patch('/jadwal/tukar/{id}', [JadwalController::class, 'updateChangeRequest'])->name('jadwal.tukar.update');

            Route::get('/izin', [IzinController::class, 'index'])->name('izin');
            Route::patch('/izin/{id}', [IzinController::class, 'updateStatus'])->name('izin.update');

            Route::get('/lembur', [LemburController::class, 'index'])->name('lembur');
            Route::post('/lembur', [LemburController::class, 'store'])->name('lembur.store');
            Route::patch('/lembur/{id}', [LemburController::class, 'updateStatus'])->name('lembur.update');
            Route::delete('/lembur/{id}', [LemburController::class, 'destroy'])->name('lembur.destroy');

            Route::get('/foto', [FotoPresensiController::class, 'index'])->name('foto.index');
            Route::post('/foto/cleanup', [FotoPresensiController::class, 'cleanup'])->name('foto.cleanup');

            Route::get('/konten', [KontenController::class, 'index'])->name('konten');
            Route::post('/konten', [KontenController::class, 'store'])->name('konten.store');
            Route::patch('/konten/{id}/fyp', [KontenController::class, 'verifyFyp'])->name('konten.fyp');
            Route::delete('/konten/{id}', [KontenController::class, 'destroy'])->name('konten.destroy');
            Route::put('/konten/settings', [KontenController::class, 'updateSettings'])->name('konten.settings');

            Route::get('/master', [MasterDataController::class, 'index'])->name('master');
            Route::post('/master/divisions', [MasterDataController::class, 'storeDivision'])->name('master.divisions.store');
            Route::put('/master/divisions/{id}', [MasterDataController::class, 'updateDivision'])->name('master.divisions.update');
            Route::delete('/master/divisions/{id}', [MasterDataController::class, 'destroyDivision'])->name('master.divisions.destroy');
            Route::post('/master/locations', [MasterDataController::class, 'storeLocation'])->name('master.locations.store');
            Route::put('/master/locations/{id}', [MasterDataController::class, 'updateLocation'])->name('master.locations.update');
            Route::delete('/master/locations/{id}', [MasterDataController::class, 'destroyLocation'])->name('master.locations.destroy');
            Route::post('/master/shifts', [MasterDataController::class, 'storeShift'])->name('master.shifts.store');
            Route::put('/master/shifts/{id}', [MasterDataController::class, 'updateShift'])->name('master.shifts.update');
            Route::delete('/master/shifts/{id}', [MasterDataController::class, 'destroyShift'])->name('master.shifts.destroy');

            Route::get('/laporkan-kehadiran-kantor', [LaporkanKehadiranKantorController::class, 'index'])->name('laporkan-kehadiran-kantor');
            Route::post('/laporkan-kehadiran-kantor', [LaporkanKehadiranKantorController::class, 'store'])->name('laporkan-kehadiran-kantor.store');
        });

        // Kantor & Tata Kelola -> Terima Laporan
        Route::prefix('terima-laporan')->name('terima-laporan.')->group(function () {
            Route::get('/kehadiran', [LaporanKehadiranController::class, 'index'])->name('kehadiran');
            Route::post('/kehadiran/receive-all', [LaporanKehadiranController::class, 'receiveAll'])->name('kehadiran.receive-all');
            Route::get('/kehadiran/{report}', [LaporanKehadiranController::class, 'show'])->name('kehadiran.show');
            Route::post('/kehadiran/{report}/receive', [LaporanKehadiranController::class, 'receive'])->name('kehadiran.receive');
            Route::delete('/kehadiran/{report}', [LaporanKehadiranController::class, 'destroy'])->name('kehadiran.destroy');
        });

        // Sub-Bisnis Unit (Donattour, Serba Baking & Ayam Goreng Bawang Putih)
        Route::get('/bisnis/{unit}', function (string $unit) {
            return match ($unit) {
                'donattour' => app(DonattourController::class)->index(),
                'serba-baking' => app(SerbaBakingController::class)->index(),
                'ayam-goreng-bawang-putih' => app(AyamGorengBawangPutihController::class)->index(),
            };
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
