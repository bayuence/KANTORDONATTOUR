<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\PresensiUser;
use App\Models\Schedule;
use App\Models\Shift;
use App\Models\ShiftChangeRequest;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class JadwalController extends Controller
{
    public function index(Request $request): View
    {
        $month = $request->string('month')->toString() ?: now('Asia/Jakarta')->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->startOfMonth()->format('Y-m-d');
        $end = Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->endOfMonth()->format('Y-m-d');

        $users = PresensiUser::with('division')
            ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
            ->orderBy('name')
            ->get(['id', 'name', 'divisionId']);

        $shifts = Shift::with('division')->orderBy('name')->get();

        $schedules = Schedule::with(['user.division', 'shift'])
            ->whereBetween('date', [$start, $end])
            ->orderByDesc('date')
            ->limit(250)
            ->get();

        $changeRequests = ShiftChangeRequest::with(['user.division', 'currentShift', 'newShift'])
            ->orderByDesc('createdAt')
            ->limit(100)
            ->get();

        return view('admin.sub-bisnis.kehadiran.jadwal', [
            'users' => $users,
            'shifts' => $shifts,
            'schedules' => $schedules,
            'changeRequests' => $changeRequests,
            'selectedMonth' => $month,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_ids' => ['required', 'array', 'min:1'],
            'user_ids.*' => ['required', 'string'],
            'shift_id' => ['required', 'string'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $start = Carbon::createFromFormat('Y-m-d', $data['start_date']);
        $end = Carbon::createFromFormat('Y-m-d', $data['end_date']);
        if ($start->gt($end)) {
            [$start, $end] = [$end, $start];
        }

        $count = 0;
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $dateStr = $d->format('Y-m-d');
            foreach ($data['user_ids'] as $userId) {
                $existing = Schedule::where('userId', $userId)->where('date', $dateStr)->first();
                if ($existing) {
                    $existing->update(['shiftId' => $data['shift_id']]);
                } else {
                    Schedule::create([
                        'id' => (string) Str::uuid(),
                        'userId' => $userId,
                        'shiftId' => $data['shift_id'],
                        'date' => $dateStr,
                        'createdAt' => now('UTC')->format('Y-m-d H:i:s'),
                    ]);
                }
                $count++;
            }
        }

        return back()->with('success', "{$count} jadwal shift berhasil disimpan.");
    }

    public function destroy(string $id): RedirectResponse
    {
        Schedule::where('id', $id)->delete();

        return back()->with('success', 'Jadwal shift berhasil dihapus.');
    }

    public function updateChangeRequest(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        $req = ShiftChangeRequest::findOrFail($id);
        $req->update([
            'status' => $data['status'],
            'adminNote' => $data['admin_note'] ?? null,
            'updatedAt' => now('UTC')->format('Y-m-d H:i:s'),
        ]);

        if ($data['status'] === 'approved' && !empty($req->newShiftId)) {
            $existing = Schedule::where('userId', $req->userId)
                ->where('date', $req->requestDate)
                ->first();

            if ($existing) {
                $existing->update(['shiftId' => $req->newShiftId]);
            } else {
                Schedule::create([
                    'id' => (string) Str::uuid(),
                    'userId' => $req->userId,
                    'shiftId' => $req->newShiftId,
                    'date' => $req->requestDate,
                    'createdAt' => now('UTC')->format('Y-m-d H:i:s'),
                ]);
            }
        }

        $label = $data['status'] === 'approved' ? 'disetujui' : 'ditolak';

        return back()->with('success', "Pengajuan tukar shift berhasil {$label}.");
    }
}
