<?php

namespace App\Http\Controllers\Admin\SubBisnis\AyamGorengBawangPutih;

use App\Http\Controllers\Controller;
use App\Services\AyamBridgeService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransaksiController extends Controller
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
        $status = (string) $request->input('status', 'all');
        $metode = (string) $request->input('metode', 'all');

        $outlets = [];
        $transactions = [];
        $itemsByOrder = [];
        $error = null;

        try {
            $outlets = $bridge->getOutlets();

            $where = ['`p`.`tanggal` BETWEEN ? AND ?'];
            $params = [$startDate, $endDate];

            if ($outletId !== '') {
                $where[] = '`p`.`outlet_id` = ?';
                $params[] = $outletId;
            }
            if (in_array($status, ['selesai', 'batal'], true)) {
                $where[] = 'LOWER(`p`.`status`) = ?';
                $params[] = $status;
            }
            if (in_array($metode, ['tunai', 'qris', 'transfer'], true)) {
                $where[] = 'LOWER(`p`.`metode`) = ?';
                $params[] = $metode;
            }

            $whereSql = implode(' AND ', $where);
            $transactions = $bridge->select("
                SELECT `p`.*, `o`.`nama` AS `outlet_nama`
                FROM `pesanan` `p`
                LEFT JOIN `outlet` `o` ON `o`.`id` = `p`.`outlet_id`
                WHERE {$whereSql}
                ORDER BY `p`.`tanggal` DESC, `p`.`waktu` DESC
                LIMIT 200
            ", $params);

            if (!empty($transactions)) {
                $orderIds = array_column($transactions, 'id');
                $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
                $allItems = $bridge->select("
                    SELECT `ip`.*, COALESCE(`pr`.`hpp`, 0) AS `hpp`
                    FROM `item_pesanan` `ip`
                    LEFT JOIN `produk` `pr` ON `pr`.`id` = `ip`.`produk_id`
                    WHERE `ip`.`pesanan_id` IN ({$placeholders})
                    ORDER BY `ip`.`id` ASC
                ", $orderIds);

                foreach ($allItems as $it) {
                    $itemsByOrder[$it['pesanan_id']][] = $it;
                }
            }
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }

        return view('admin.sub-bisnis.ayam-goreng-bawang-putih.transaksi', [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'outletId' => $outletId,
            'status' => $status,
            'metode' => $metode,
            'outlets' => $outlets,
            'transactions' => $transactions,
            'itemsByOrder' => $itemsByOrder,
            'error' => $error,
        ]);
    }

    public function update(Request $request, string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:selesai,batal'],
            'metode' => ['required', 'in:tunai,qris,transfer'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'alasan_batal' => ['nullable', 'string', 'max:500'],
            'bukti_transfer' => ['nullable', 'string'],
            'items' => ['nullable', 'array'],
            'items.*.id' => ['required_with:items', 'string'],
            'items.*.qty' => ['required_with:items', 'integer', 'min:1', 'max:999'],
            'items.*.harga_satuan' => ['required_with:items', 'integer', 'min:0'],
        ]);

        if (!empty($validated['items'])) {
            $newTotal = 0;
            foreach ($validated['items'] as $item) {
                $qty = (int) $item['qty'];
                $harga = (int) $item['harga_satuan'];
                $subtotal = $qty * $harga;
                $newTotal += $subtotal;
                $bridge->execute(
                    'UPDATE `item_pesanan` SET `qty` = ?, `subtotal` = ? WHERE `id` = ? AND `pesanan_id` = ?',
                    [$qty, $subtotal, $item['id'], $id]
                );
            }
            $bridge->execute(
                'UPDATE `pesanan` SET `status` = ?, `metode` = ?, `catatan` = ?, `alasan_batal` = ?, `total` = ? WHERE `id` = ?',
                [
                    $validated['status'],
                    $validated['metode'],
                    $validated['catatan'] ?? null,
                    $validated['alasan_batal'] ?? null,
                    $newTotal,
                    $id,
                ]
            );
        } else {
            $bridge->execute(
                'UPDATE `pesanan` SET `status` = ?, `metode` = ?, `catatan` = ?, `alasan_batal` = ? WHERE `id` = ?',
                [
                    $validated['status'],
                    $validated['metode'],
                    $validated['catatan'] ?? null,
                    $validated['alasan_batal'] ?? null,
                    $id,
                ]
            );
        }

        if (!empty($validated['bukti_transfer'])) {
            $bridge->execute(
                'UPDATE `pesanan` SET `bukti_transfer` = ? WHERE `id` = ?',
                [$validated['bukti_transfer'], $id]
            );
        }

        return back()->with('status', 'Transaksi berhasil diperbarui.');
    }

    public function destroy(string $id, AyamBridgeService $bridge): RedirectResponse
    {
        $bridge->execute('DELETE FROM `item_pesanan` WHERE `pesanan_id` = ?', [$id]);
        $bridge->execute('DELETE FROM `pesanan` WHERE `id` = ?', [$id]);

        return back()->with('status', 'Transaksi berhasil dihapus permanen.');
    }
}
