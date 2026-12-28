<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HargaPerTokoController extends Controller
{
    public function index(Request $request, AyamBridgeService $bridge): View
    {
        $outlets = [];
        $products = [];
        $overrides = [];
        $selectedOutletId = (string) $request->input('outlet_id', '');
        $error = null;

        try {
            $outlets = $bridge->getOutlets();
            if ($selectedOutletId === '' && !empty($outlets)) {
                $selectedOutletId = (string) $outlets[0]['id'];
            }

            $products = $bridge->getProducts();

            if ($selectedOutletId !== '') {
                $rows = $bridge->select(
                    'SELECT * FROM `harga_outlet` WHERE `outlet_id` = ?',
                    [$selectedOutletId]
                );
                foreach ($rows as $r) {
                    $overrides[$r['produk_id']] = $r;
                }
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.harga-toko', [
            'outlets' => $outlets,
            'selectedOutletId' => $selectedOutletId,
            'products' => $products,
            'overrides' => $overrides,
            'error' => $error,
        ]);
    }

    public function save(Request $request, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'string', 'max:64'],
            'prices' => ['required', 'array'],
            'prices.*.harga' => ['required', 'integer', 'min:0'],
            'prices.*.aktif' => ['nullable', 'boolean'],
        ]);

        $outletId = $validated['outlet_id'];

        $existing = $bridge->select('SELECT `id`, `produk_id` FROM `harga_outlet` WHERE `outlet_id` = ?', [$outletId]);
        $existingMap = [];
        foreach ($existing as $row) {
            $existingMap[$row['produk_id']] = $row['id'];
        }

        foreach ($validated['prices'] as $produkId => $data) {
            $harga = (int) $data['harga'];
            $aktif = !empty($data['aktif']) ? 1 : 0;

            if (isset($existingMap[$produkId])) {
                $bridge->execute(
                    'UPDATE `harga_outlet` SET `harga` = ?, `aktif` = ? WHERE `id` = ?',
                    [$harga, $aktif, $existingMap[$produkId]]
                );
            } else {
                $bridge->execute(
                    'INSERT INTO `harga_outlet` (`id`, `outlet_id`, `produk_id`, `harga`, `aktif`) VALUES (?, ?, ?, ?, ?)',
                    [(string) Str::uuid(), $outletId, $produkId, $harga, $aktif]
                );
            }
        }

        return redirect()
            ->route('admin.ayam.harga-toko', ['outlet_id' => $outletId])
            ->with('status', 'Pengaturan menu & harga cabang berhasil disimpan.');
    }
}
