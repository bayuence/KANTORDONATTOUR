<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormatStrukController extends Controller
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

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.format-struk', [
            'outlets' => $outlets,
            'error' => $error,
        ]);
    }

    public function update(Request $request, string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_struk' => ['nullable', 'string', 'max:1000'],
        ]);

        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $bridge->execute(
            'UPDATE `outlet` SET `catatan_struk` = ?, `diubah_pada` = ? WHERE `id` = ?',
            [
                $validated['catatan_struk'] ?? null,
                $now,
                $id,
            ]
        );

        return back()->with('status', 'Format catatan struk berhasil diperbarui.');
    }
}
