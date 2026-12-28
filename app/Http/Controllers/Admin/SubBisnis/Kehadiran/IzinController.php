<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IzinController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString() ?: 'all';
        $monthFilter = $request->string('month')->toString();

        // Never select "photo" column on list queries
        $query = LeaveRequest::with('user.division')
            ->select(['id', 'userId', 'requestDate', 'reason', 'status', 'adminNote', 'type', 'approvedBy', 'createdAt'])
            ->orderByDesc('requestDate');

        if ($statusFilter !== 'all') {
            $query->whereRaw('LOWER(COALESCE(status, \'\')) = ?', [strtolower($statusFilter)]);
        }

        if ($monthFilter !== '') {
            $query->where('requestDate', 'like', "{$monthFilter}%");
        }

        $leaves = $query->limit(150)->get();

        return view('admin.sub-bisnis.kehadiran.izin', [
            'leaves' => $leaves,
            'statusFilter' => $statusFilter,
            'monthFilter' => $monthFilter,
        ]);
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $leave = LeaveRequest::findOrFail($id);
        $leave->update([
            'status' => $data['status'],
            'adminNote' => $data['admin_note'] ?? $leave->adminNote,
            'approvedBy' => $request->user()->name,
            'updatedAt' => now('UTC')->format('Y-m-d H:i:s'),
        ]);

        $label = $data['status'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Pengajuan {$leave->type} berhasil {$label}.");
    }
}
