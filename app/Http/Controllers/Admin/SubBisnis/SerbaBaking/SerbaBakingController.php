<?php

namespace App\Http\Controllers\Admin\SubBisnis\SerbaBaking;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SerbaBakingController extends Controller
{
    public const TABS = [
        'gudang-master' => 'Gudang - Master Barang',
        'gudang-mutasi' => 'Gudang - Log Mutasi',
        'gudang-stok' => 'Gudang - Stok Gudang & Display',
        'gudang-non-supplier' => 'Gudang - Barang Non Supplier',
        'gudang-supplier' => 'Supplier - Kelola Supplier',
        'supplier-barang' => 'Supplier - Barang Supplier',
        'admin-masuk' => 'Edit Barang Masuk',
        'admin-keluar' => 'Kelola Barang Keluar',
        'admin-riwayat-kasir' => 'Kelola Riwayat Kasir',
        'admin-online' => 'Kelola Jualan Online',
        'admin-outlet' => 'Kelola Outlet',
        'admin-qris' => 'Atur QRIS',
        'admin-struk' => 'Kelola Struk',
        'opname' => 'Audit Stok / Opname',
        'admin-master' => 'Kelola Kategori & Satuan',
    ];

    public function index(): RedirectResponse
    {
        return redirect()->route('admin.serba-baking.tab', ['tab' => 'gudang-master']);
    }

    public function tab(string $tab, Request $request): View
    {
        abort_unless(isset(self::TABS[$tab]), 404);

        $embedUrl = 'https://serbabaking.donattour.com/?' . http_build_query([
            'embed' => 1,
            'tab' => $tab,
            'sso_name' => $request->user()?->name ?? 'Admin',
            'sso_role' => 'admin',
        ]);

        return view('admin.sub-bisnis.serba-baking.index', [
            'tab' => $tab,
            'tabTitle' => self::TABS[$tab],
            'embedUrl' => $embedUrl,
        ]);
    }
}
