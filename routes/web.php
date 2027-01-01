<?php

use App\Http\Controllers\Admin\Executive\DashboardController;
use App\Http\Controllers\Admin\KantorTataKelola\FileDokumen\DocumentController;
use App\Http\Controllers\Admin\KantorTataKelola\KelolaAkun\AdminUserController;
use App\Http\Controllers\Admin\KantorTataKelola\Membership\MembershipController;
use App\Http\Controllers\Admin\KantorTataKelola\TerimaLaporan\LaporanKehadiranController;
use App\Http\Controllers\Admin\KantorTataKelola\Voucher\EmployeeDiscountController;
use App\Http\Controllers\Admin\KantorTataKelola\Voucher\VoucherController;
use App\Http\Controllers\Admin\LiveVersionController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\AyamGorengBawangPutihController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\FormatStrukController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\HargaPerTokoController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\KatalogMenuController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\LaporanController as AyamLaporanController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\LokasiCabangController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\MetodePembayaranController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\PengeluaranController as AyamPengeluaranController;
use App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih\TransaksiController as AyamTransaksiController;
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

        // Kantor & Tata Kelola -> Membership (Anggota & Riwayat Transaksi)
        Route::prefix('membership')->name('membership.')->group(function () {
            Route::get('/', [MembershipController::class, 'index'])->name('index');
            Route::post('/', [MembershipController::class, 'store'])->name('store');
            Route::put('/{member}', [MembershipController::class, 'update'])->name('update');
            Route::delete('/{member}', [MembershipController::class, 'destroy'])->name('destroy');

            Route::get('/riwayat', [MembershipController::class, 'riwayat'])->name('riwayat');
            Route::post('/riwayat', [MembershipController::class, 'storeTransaction'])->name('riwayat.store');
            Route::delete('/riwayat/{transaction}', [MembershipController::class, 'destroyTransaction'])->name('riwayat.destroy');
            Route::get('/reward', [MembershipController::class, 'reward'])->name('reward');
            Route::post('/reward', [MembershipController::class, 'storeReward'])->name('reward.store');
            Route::put('/reward/{reward}', [MembershipController::class, 'updateReward'])->name('reward.update');
            Route::patch('/reward/{reward}/toggle', [MembershipController::class, 'toggleReward'])->name('reward.toggle');
            Route::delete('/reward/{reward}', [MembershipController::class, 'destroyReward'])->name('reward.destroy');
        });

        // Kantor & Tata Kelola -> Voucher
        Route::get('/voucher', [VoucherController::class, 'index'])->name('voucher.index');
        Route::get('/voucher/aktif', [VoucherController::class, 'aktif'])->name('voucher.aktif');
        Route::get('/voucher/riwayat', [VoucherController::class, 'riwayat'])->name('voucher.riwayat');
        Route::get('/voucher/diskon-pegawai', [EmployeeDiscountController::class, 'index'])->name('voucher.diskon-pegawai');
        Route::post('/voucher/diskon-pegawai', [EmployeeDiscountController::class, 'store'])->name('voucher.diskon-pegawai.store');
        Route::put('/voucher/diskon-pegawai/{discount}', [EmployeeDiscountController::class, 'update'])->name('voucher.diskon-pegawai.update');
        Route::patch('/voucher/diskon-pegawai/{discount}/toggle', [EmployeeDiscountController::class, 'toggle'])->name('voucher.diskon-pegawai.toggle');
        Route::delete('/voucher/diskon-pegawai/{discount}', [EmployeeDiscountController::class, 'destroy'])->name('voucher.diskon-pegawai.destroy');
        Route::get('/voucher/riwayat-diskon-pegawai', [EmployeeDiscountController::class, 'riwayat'])->name('voucher.riwayat-diskon-pegawai');
        Route::post('/voucher', [VoucherController::class, 'store'])->name('voucher.store');
        Route::put('/voucher/{voucher}', [VoucherController::class, 'update'])->name('voucher.update');
        Route::patch('/voucher/{voucher}/toggle', [VoucherController::class, 'toggle'])->name('voucher.toggle');
        Route::delete('/voucher/{voucher}', [VoucherController::class, 'destroy'])->name('voucher.destroy');

        // Kantor & Tata Kelola -> Terima Laporan
        Route::prefix('terima-laporan')->name('terima-laporan.')->group(function () {
            Route::get('/kehadiran', [LaporanKehadiranController::class, 'index'])->name('kehadiran');
            Route::post('/kehadiran/receive-all', [LaporanKehadiranController::class, 'receiveAll'])->name('kehadiran.receive-all');
            Route::get('/kehadiran/{report}', [LaporanKehadiranController::class, 'show'])->name('kehadiran.show');
            Route::post('/kehadiran/{report}/receive', [LaporanKehadiranController::class, 'receive'])->name('kehadiran.receive');
            Route::post('/kehadiran/{report}/archive', [LaporanKehadiranController::class, 'archiveToDocuments'])->name('kehadiran.archive');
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

        // Serba Baking (15 Sub-Menu Admin Embed SSO)
        Route::get('/serba-baking/{tab}', [SerbaBakingController::class, 'tab'])->name('serba-baking.tab');

        // Ayam Goreng Bawang Putih (8 Sub-Menu Admin -> donattou_ayam Bridge)
        Route::prefix('ayam')->name('ayam.')->group(function () {
            Route::get('/laporan', [AyamLaporanController::class, 'index'])->name('laporan');

            Route::get('/transaksi', [AyamTransaksiController::class, 'index'])->name('transaksi');
            Route::put('/transaksi/{id}', [AyamTransaksiController::class, 'update'])->name('transaksi.update');
            Route::delete('/transaksi/{id}', [AyamTransaksiController::class, 'destroy'])->name('transaksi.destroy');

            Route::get('/pengeluaran', [AyamPengeluaranController::class, 'index'])->name('pengeluaran');
            Route::post('/pengeluaran', [AyamPengeluaranController::class, 'store'])->name('pengeluaran.store');
            Route::delete('/pengeluaran/{id}', [AyamPengeluaranController::class, 'destroy'])->name('pengeluaran.destroy');

            Route::get('/katalog-menu', [KatalogMenuController::class, 'index'])->name('katalog-menu');
            Route::post('/katalog-menu', [KatalogMenuController::class, 'store'])->name('katalog-menu.store');
            Route::put('/katalog-menu/{id}', [KatalogMenuController::class, 'update'])->name('katalog-menu.update');
            Route::delete('/katalog-menu/{id}', [KatalogMenuController::class, 'destroy'])->name('katalog-menu.destroy');

            Route::get('/lokasi-cabang', [LokasiCabangController::class, 'index'])->name('lokasi-cabang');
            Route::post('/lokasi-cabang', [LokasiCabangController::class, 'store'])->name('lokasi-cabang.store');
            Route::put('/lokasi-cabang/{id}', [LokasiCabangController::class, 'update'])->name('lokasi-cabang.update');
            Route::delete('/lokasi-cabang/{id}', [LokasiCabangController::class, 'destroy'])->name('lokasi-cabang.destroy');

            Route::get('/harga-toko', [HargaPerTokoController::class, 'index'])->name('harga-toko');
            Route::post('/harga-toko', [HargaPerTokoController::class, 'save'])->name('harga-toko.save');

            Route::get('/metode-pembayaran', [MetodePembayaranController::class, 'index'])->name('metode-pembayaran');
            Route::put('/metode-pembayaran/{id}', [MetodePembayaranController::class, 'update'])->name('metode-pembayaran.update');

            Route::get('/format-struk', [FormatStrukController::class, 'index'])->name('format-struk');
            Route::put('/format-struk/{id}', [FormatStrukController::class, 'update'])->name('format-struk.update');
        });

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
        Route::put('/dokumen/folders/{folder}', [DocumentController::class, 'updateFolder'])->name('documents.folders.update');
        Route::patch('/dokumen/folders/{folder}/move', [DocumentController::class, 'moveFolder'])->name('documents.folders.move');
        Route::delete('/dokumen/folders/{folder}', [DocumentController::class, 'destroyFolder'])->name('documents.folders.destroy');
        Route::post('/dokumen/upload', [DocumentController::class, 'upload'])->name('documents.upload');
        Route::patch('/dokumen/{file}/move', [DocumentController::class, 'moveFile'])->name('documents.move');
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
