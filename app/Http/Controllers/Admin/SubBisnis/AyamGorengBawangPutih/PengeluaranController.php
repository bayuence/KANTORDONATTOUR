<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PengeluaranController extends Controller
{
    public function index(Request $request, AyamBridgeService $bridge): View
    {
        $now = Carbon::now('Asia/Jakarta');
        $startDate = (string) $request->input('start_date', $now->copy()->startOfMonth()->format('Y-m-d'));
        $endDate = (string) $request->input('end_date', $now->format('Y-m-d'));
        if ($startDate > $endDate) {
            [$startDate, $endDate] = [$endDate, $startDate];
        }
        $outletId = (string) $request->input('outlet_id', '');

        $outlets = [];
        $expenses = [];
        $error = null;

        try {
            $outlets = $bridge->getOutlets();
            $params = [$startDate, $endDate];
            $sql = 'SELECT * FROM `pengeluaran` WHERE `tanggal` BETWEEN ? AND ?';
            if ($outletId !== '') {
                $sql .= ' AND `outlet_id` = ?';
                $params[] = $outletId;
            }
            $sql .= ' ORDER BY `tanggal` DESC, `waktu` DESC LIMIT 200';
            $expenses = $bridge->select($sql, $params);
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.pengeluaran', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'outletId' => $outletId,
            'outlets' => $outlets,
            'expenses' => $expenses,
            'error' => $error,
        ]);
    }

    public function store(Request $request, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'string', 'max:64'],
            'tanggal' => ['required', 'date'],
            'kategori' => ['required', 'string', 'max:100'],
            'kasir_nama' => ['required', 'string', 'max:100'],
            'nominal' => ['required', 'integer', 'min:1'],
            'metode' => ['required', 'in:tunai,transfer'],
            'keterangan' => ['required', 'string', 'max:500'],
        ]);

        $outlet = $bridge->getOutlet($validated['outlet_id']);
        $now = Carbon::now('Asia/Jakarta');

        $bridge->execute(
            'INSERT INTO `pengeluaran` (`id`, `outlet_id`, `outlet_nama`, `tanggal`, `waktu`, `kategori`, `keterangan`, `nominal`, `metode`, `kasir_nama`, `dibuat_pada`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                (string) Str::uuid(),
                $validated['outlet_id'],
                $outlet['nama'] ?? '-',
                $validated['tanggal'],
                $now->format('H:i:s'),
                $validated['kategori'],
                $validated['keterangan'],
                (int) $validated['nominal'],
                $validated['metode'],
                $validated['kasir_nama'],
                $now->format('Y-m-d H:i:s'),
            ]
        );

        return back()->with('status', 'Catatan pengeluaran berhasil ditambahkan.');
    }

    public function destroy(string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $bridge->execute('DELETE FROM `pengeluaran` WHERE `id` = ?', [$id]);

        return back()->with('status', 'Catatan pengeluaran berhasil dihapus.');
    }
}
