<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MetodePembayaranController extends Controller
{
    public function index(AyamBridgeService $bridge): View
    {
        $outlets = [];
        $error = null;

        try {
            $outlets = $bridge->getOutlets();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.metode-pembayaran', [
            'outlets' => $outlets,
            'error' => $error,
        ]);
    }

    public function update(Request $request, string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'qris_payload' => ['nullable', 'string', 'max:2000'],
            'qris_merchant_name' => ['nullable', 'string', 'max:150'],
            'qris_merchant_city' => ['nullable', 'string', 'max:100'],
            'qris_image' => ['nullable', 'string'],
        ]);

        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $bridge->execute(
            'UPDATE `outlet` SET `qris_payload` = ?, `qris_merchant_name` = ?, `qris_merchant_city` = ?, `qris_image` = ?, `diubah_pada` = ? WHERE `id` = ?',
            [
                $validated['qris_payload'] ?? null,
                $validated['qris_merchant_name'] ?? null,
                $validated['qris_merchant_city'] ?? null,
                $validated['qris_image'] ?? null,
                $now,
                $id,
            ]
        );

        return back()->with('status', 'Pengaturan QRIS metode pembayaran berhasil disimpan.');
    }
}
