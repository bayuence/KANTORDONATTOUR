<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\PresensiUser;
use App\Models\Schedule;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SuntikPresensiController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->string('date')->toString() ?: Carbon::now('Asia/Jakarta')->format('Y-m-d');

        $users = PresensiUser::with('division')
            ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
            ->orderBy('name')
            ->get(['id', 'name', 'divisionId', 'role']);

        $shifts = Shift::with(['location', 'division'])
            ->orderBy('name')
            ->get();

        $utcStart = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')->startOfDay()->utc()->format('Y-m-d H:i:s');
        $utcEnd = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')->endOfDay()->utc()->format('Y-m-d H:i:s');

        $todayRecords = Attendance::with('user.division')
            ->select(['id', 'userId', 'type', 'location', 'timestamp'])
            ->whereBetween('timestamp', [$utcStart, $utcEnd])
            ->orderByDesc('timestamp')
            ->limit(60)
            ->get();

        return view('admin.sub-bisnis.kehadiran.suntik', [
            'users' => $users,
            'shifts' => $shifts,
            'todayRecords' => $todayRecords,
            'selectedDate' => $date,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'string'],
            'date' => ['required', 'date_format:Y-m-d'],
            'shift_id' => ['nullable', 'string'],
            'mode' => ['required', 'in:in,out,both'],
            'in_time' => ['required_if:mode,in,both', 'nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'out_time' => ['required_if:mode,out,both', 'nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'location' => ['nullable', 'string', 'max:1000'],
        ]);

        $shift = !empty($data['shift_id']) ? Shift::with('location')->find($data['shift_id']) : null;
        $locationPayload = trim((string) ($data['location'] ?? ''));

        if ($locationPayload === '' && $shift?->location) {
            $locationPayload = json_encode([
                'lat' => (float) $shift->location->latitude,
                'lng' => (float) $shift->location->longitude,
                'name' => $shift->location->name,
                'injectedBy' => $request->user()->name,
            ]);
        } elseif ($locationPayload === '') {
            $locationPayload = json_encode(['note' => 'Suntik Presensi Admin', 'injectedBy' => $request->user()->name]);
        }

        if (in_array($data['mode'], ['in', 'both'], true) && !empty($data['in_time'])) {
            $inTime = strlen($data['in_time']) === 5 ? $data['in_time'] . ':00' : $data['in_time'];
            $inUtc = Carbon::createFromFormat('Y-m-d H:i:s', "{$data['date']} {$inTime}", 'Asia/Jakarta')
                ->utc()
                ->format('Y-m-d H:i:s');

            Attendance::create([
                'id' => (string) Str::uuid(),
                'userId' => $data['user_id'],
                'type' => 'in',
                'location' => $locationPayload,
                'timestamp' => $inUtc,
            ]);
        }

        if (in_array($data['mode'], ['out', 'both'], true) && !empty($data['out_time'])) {
            $outTime = strlen($data['out_time']) === 5 ? $data['out_time'] . ':00' : $data['out_time'];
            $outWib = Carbon::createFromFormat('Y-m-d H:i:s', "{$data['date']} {$outTime}", 'Asia/Jakarta');

            if ($data['mode'] === 'both' && !empty($data['in_time'])) {
                $inCompare = strlen($data['in_time']) === 5 ? $data['in_time'] . ':00' : $data['in_time'];
                $inWib = Carbon::createFromFormat('Y-m-d H:i:s', "{$data['date']} {$inCompare}", 'Asia/Jakarta');
                if ($outWib->lte($inWib)) {
                    $outWib->addDay();
                }
            }

            Attendance::create([
                'id' => (string) Str::uuid(),
                'userId' => $data['user_id'],
                'type' => 'out',
                'location' => $locationPayload,
                'timestamp' => $outWib->utc()->format('Y-m-d H:i:s'),
            ]);
        }

        if ($shift) {
            $existing = Schedule::where('userId', $data['user_id'])
                ->where('date', $data['date'])
                ->first();

            if ($existing) {
                $existing->update(['shiftId' => $shift->id]);
            } else {
                Schedule::create([
                    'id' => (string) Str::uuid(),
                    'userId' => $data['user_id'],
                    'shiftId' => $shift->id,
                    'date' => $data['date'],
                    'createdAt' => now('UTC')->format('Y-m-d H:i:s'),
                ]);
            }
        }

        $userName = PresensiUser::find($data['user_id'])?->name ?? 'Karyawan';

        return back()->with('success', "Presensi {$userName} pada {$data['date']} berhasil disuntik & disinkronkan.");
    }
}
