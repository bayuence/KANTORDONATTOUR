<?php

namespace App\Http\Controllers\Admin\KantorTataKelola\TerimaLaporan;

use App\Http\Controllers\Controller;
use App\Models\KantorReport;
use App\Models\OfficeFolder;
use App\Services\FileManagerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LaporanKehadiranController extends Controller
{
    public function index(Request $request): View
    {
        KantorReport::ensureTableExists();
        $defaultFolder = OfficeFolder::ensureDefaultLaporanHierarchy($request->user()?->id);
        $archiveFolders = OfficeFolder::flatTree();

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
            'archiveFolders' => $archiveFolders,
            'defaultArchiveFolderId' => $defaultFolder?->id,
        ]);
    }

    public function show(Request $request, KantorReport $report): View
    {
        $defaultFolder = OfficeFolder::ensureDefaultLaporanHierarchy($request->user()?->id);

        return view('admin.kantor-tata-kelola.terima-laporan.kehadiran-detail', [
            'report' => $report,
            'archiveFolders' => OfficeFolder::flatTree(),
            'defaultArchiveFolderId' => $defaultFolder?->id,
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

    public function archiveToDocuments(Request $request, KantorReport $report, FileManagerService $fileService): RedirectResponse
    {
        $validated = $request->validate([
            'folder_id' => ['required', 'integer', 'exists:office_folders,id'],
        ]);

        $folder = OfficeFolder::findOrFail($validated['folder_id']);

        // Auto-mark received when archived by admin
        if ($report->status === 'pending') {
            $report->update([
                'status' => 'received',
                'received_by' => $request->user()?->name ?? 'Admin Kantor',
                'received_at' => now(),
            ]);
        }

        $html = view('admin.kantor-tata-kelola.terima-laporan.archive-html', [
            'report' => $report,
        ])->render();

        $safeSlug = Str::slug($report->title) ?: 'laporan-kehadiran';
        $filename = "{$safeSlug}.html";

        $fileService->saveGeneratedReport($folder, $filename, $html, $request->user(), $request);

        if ($request->boolean('move')) {
            $report->delete();

            return redirect()
                ->route('admin.terima-laporan.kehadiran')
                ->with([
                    'status' => "Laporan berhasil dipindahkan ke folder \"{$folder->name}\" di File & Dokumen Kantor.",
                    'archived_folder_id' => $folder->id,
                ]);
        }

        return back()->with([
            'status' => "Laporan berhasil disimpan ke folder \"{$folder->name}\" di File & Dokumen Kantor.",
            'archived_folder_id' => $folder->id,
        ]);
    }

    public function destroy(KantorReport $report): RedirectResponse
    {
        $report->delete();

        return back()->with('status', 'Laporan berhasil dihapus dari arsip.');
    }
}
