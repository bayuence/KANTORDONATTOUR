<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use App\Models\PresensiUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class LemburController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->string('status')->toString() ?: 'all';
        $monthFilter = $request->string('month')->toString();

        $query = Overtime::with('user.division')->orderByDesc('date');
        if ($statusFilter !== 'all') {
            $query->whereRaw("LOWER(COALESCE(status, '')) = ?", [strtolower($statusFilter)]);
        }
        if ($monthFilter !== '') {
            $query->where('date', 'like', "{$monthFilter}%");
        }

        $overtimes = $query->limit(150)->get();
        $users = PresensiUser::with('division')
            ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
            ->orderBy('name')
            ->get(['id', 'name', 'divisionId']);

        return view('admin.sub-bisnis.kehadiran.lembur', [
            'overtimes' => $overtimes,
            'users' => $users,
            'statusFilter' => $statusFilter,
            'monthFilter' => $monthFilter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
            'duration_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'status' => ['required', 'in:pending,approved,rejected'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        Overtime::create([
            'id' => (string) Str::uuid(),
            'userId' => $data['user_id'],
            'date' => $data['date'],
            'durationMinutes' => (int) $data['duration_minutes'],
            'status' => $data['status'],
            'note' => $data['note'] ?? null,
            'createdAt' => now('UTC')->format('Y-m-d H:i:s'),
        ]);

        return back()->with('success', 'Data lembur berhasil disimpan.');
    }

    public function updateStatus(Request $request, string $id): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:approved,rejected,pending'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
        ]);

        $overtime = Overtime::findOrFail($id);
        $payload = ['status' => $data['status']];
        if (isset($data['duration_minutes'])) {
            $payload['durationMinutes'] = (int) $data['duration_minutes'];
        }
        $overtime->update($payload);

        return back()->with('success', "Status lembur berhasil diubah menjadi {$data['status']}.");
    }

    public function destroy(string $id): RedirectResponse
    {
        Overtime::where('id', $id)->delete();

        return back()->with('success', 'Data lembur berhasil dihapus.');
    }
}
