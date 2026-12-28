<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\PresensiUser;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FotoPresensiController extends Controller
{
    public function index(Request $request): View
    {
        $date = $request->string('date')->toString() ?: Carbon::now('Asia/Jakarta')->format('Y-m-d');
        $userId = trim($request->string('user_id')->toString());

        $utcStart = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')->startOfDay()->utc()->format('Y-m-d H:i:s');
        $utcEnd = Carbon::createFromFormat('Y-m-d', $date, 'Asia/Jakarta')->endOfDay()->utc()->format('Y-m-d H:i:s');

        $query = Attendance::with('user.division')
            ->select(['id', 'userId', 'type', 'timestamp', 'photo'])
            ->whereNotNull('photo')
            ->where('photo', '!=', '')
            ->whereBetween('timestamp', [$utcStart, $utcEnd])
            ->orderByDesc('timestamp');

        if ($userId !== '') {
            $query->where('userId', $userId);
        }

        $photos = $query->simplePaginate(12)->withQueryString();
        $totalWithPhoto = Attendance::whereNotNull('photo')->where('photo', '!=', '')->count();

        $users = PresensiUser::whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.sub-bisnis.kehadiran.foto', [
            'photos' => $photos,
            'users' => $users,
            'selectedDate' => $date,
            'selectedUserId' => $userId,
            'totalWithPhoto' => $totalWithPhoto,
        ]);
    }

    public function cleanup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'before_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $utcCutoff = Carbon::createFromFormat('Y-m-d', $data['before_date'], 'Asia/Jakarta')
            ->startOfDay()
            ->utc()
            ->format('Y-m-d H:i:s');

        $affected = Attendance::where('timestamp', '<', $utcCutoff)
            ->whereNotNull('photo')
            ->where('photo', '!=', '')
            ->update(['photo' => null]);

        return back()->with('success', "{$affected} foto absensi sebelum {$data['before_date']} berhasil dibersihkan (riwayat jam absen tetap aman).");
    }
}
