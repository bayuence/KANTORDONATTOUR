<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KatalogMenuController extends Controller
{
    public function index(AyamBridgeService $bridge): View
    {
        $products = [];
        $error = null;

        try {
            $products = $bridge->getProducts();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.katalog-menu', [
            'products' => $products,
            'error' => $error,
        ]);
    }

    public function store(Request $request, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'paket' => ['nullable', 'string', 'max:100'],
            'varian' => ['nullable', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'integer', 'min:0'],
            'hpp' => ['required', 'integer', 'min:0'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $bridge->execute(
            'INSERT INTO `produk` (`id`, `nama`, `paket`, `varian`, `kategori`, `harga`, `hpp`, `aktif`, `urutan`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                (string) Str::uuid(),
                $validated['nama'],
                $validated['paket'] ?? '',
                $validated['varian'] ?? '',
                $validated['kategori'],
                (int) $validated['harga'],
                (int) $validated['hpp'],
                $request->boolean('aktif', true) ? 1 : 0,
                (int) ($validated['urutan'] ?? 0),
            ]
        );

        return back()->with('status', 'Produk berhasil ditambahkan.');
    }

    public function update(Request $request, string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'paket' => ['nullable', 'string', 'max:100'],
            'varian' => ['nullable', 'string', 'max:100'],
            'kategori' => ['required', 'string', 'max:100'],
            'harga' => ['required', 'integer', 'min:0'],
            'hpp' => ['required', 'integer', 'min:0'],
            'urutan' => ['nullable', 'integer', 'min:0'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $bridge->execute(
            'UPDATE `produk` SET `nama` = ?, `paket` = ?, `varian` = ?, `kategori` = ?, `harga` = ?, `hpp` = ?, `aktif` = ?, `urutan` = ? WHERE `id` = ?',
            [
                $validated['nama'],
                $validated['paket'] ?? '',
                $validated['varian'] ?? '',
                $validated['kategori'],
                (int) $validated['harga'],
                (int) $validated['hpp'],
                $request->boolean('aktif') ? 1 : 0,
                (int) ($validated['urutan'] ?? 0),
                $id,
            ]
        );

        return back()->with('status', 'Produk berhasil diperbarui.');
    }

    public function destroy(string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $bridge->execute('DELETE FROM `harga_outlet` WHERE `produk_id` = ?', [$id]);
        $bridge->execute('DELETE FROM `produk` WHERE `id` = ?', [$id]);

        return back()->with('status', 'Produk berhasil dihapus.');
    }
}
