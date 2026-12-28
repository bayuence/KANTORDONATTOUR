<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\TerimaLaporan;

use App\Http\Controllers\Controller;
use App\Models\KantorReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaporanKehadiranController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'all');
        if (!in_array($status, ['all', 'pending', 'received'], true)) {
            $status = 'all';
        }

        $query = KantorReport::where('category', 'kehadiran')->latest();
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $reports = $query->get();

        $counts = [
            'all' => KantorReport::where('category', 'kehadiran')->count(),
            'pending' => KantorReport::where('category', 'kehadiran')->where('status', 'pending')->count(),
            'received' => KantorReport::where('category', 'kehadiran')->where('status', 'received')->count(),
        ];

        return view('admin.kantor-tata-kelola.terima-laporan.kehadiran', [
            'reports' => $reports,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    public function show(KantorReport $report): View
    {
        return view('admin.kantor-tata-kelola.terima-laporan.kehadiran-detail', [
            'report' => $report,
        ]);
    }

    public function receive(Request $request, KantorReport $report): RedirectResponse
    {
        $validated = $request->validate([
            'receipt_note' => ['nullable', 'string', 'max:500'],
        ]);

        $report->update([
            'status' => 'received',
            'received_by' => auth()->user()?->name ?? 'Admin Kantor',
            'received_at' => now(),
            'receipt_note' => trim((string) ($validated['receipt_note'] ?? '')) ?: null,
        ]);

        return back()->with('status', "Laporan \"{$report->title}\" berhasil diterima.");
    }

    public function receiveAll(): RedirectResponse
    {
        $count = KantorReport::where('category', 'kehadiran')
            ->where('status', 'pending')
            ->update([
                'status' => 'received',
                'received_by' => auth()->user()?->name ?? 'Admin Kantor',
                'received_at' => now(),
            ]);

        return back()->with('status', "{$count} laporan kehadiran ditandai sudah diterima.");
    }

    public function destroy(KantorReport $report): RedirectResponse
    {
        $report->delete();

        return back()->with('status', 'Laporan berhasil dihapus dari arsip.');
    }
}
