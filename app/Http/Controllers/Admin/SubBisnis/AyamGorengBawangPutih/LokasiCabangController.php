<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LokasiCabangController extends Controller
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

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.lokasi-cabang', [
            'outlets' => $outlets,
            'error' => $error,
        ]);
    }

    public function store(Request $request, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $bridge->execute(
            'INSERT INTO `outlet` (`id`, `kode`, `nama`, `alamat`, `telepon`, `aktif`, `sumber`, `diubah_pada`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                (string) Str::uuid(),
                strtoupper(trim($validated['kode'])),
                trim($validated['nama']),
                $validated['alamat'] ?? '',
                $validated['telepon'] ?? '',
                $request->boolean('aktif', true) ? 1 : 0,
                'kantor',
                $now,
            ]
        );

        return back()->with('status', 'Cabang toko berhasil ditambahkan.');
    }

    public function update(Request $request, string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'kode' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:300'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'aktif' => ['nullable', 'boolean'],
        ]);

        $now = Carbon::now('Asia/Jakarta')->format('Y-m-d H:i:s');

        $bridge->execute(
            'UPDATE `outlet` SET `kode` = ?, `nama` = ?, `alamat` = ?, `telepon` = ?, `aktif` = ?, `diubah_pada` = ? WHERE `id` = ?',
            [
                strtoupper(trim($validated['kode'])),
                trim($validated['nama']),
                $validated['alamat'] ?? '',
                $validated['telepon'] ?? '',
                $request->boolean('aktif') ? 1 : 0,
                $now,
                $id,
            ]
        );

        return back()->with('status', 'Data cabang toko berhasil diperbarui.');
    }

    public function destroy(string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $bridge->execute('DELETE FROM `harga_outlet` WHERE `outlet_id` = ?', [$id]);
        $bridge->execute('DELETE FROM `outlet` WHERE `id` = ?', [$id]);

        return back()->with('status', 'Cabang toko berhasil dihapus.');
    }
}
