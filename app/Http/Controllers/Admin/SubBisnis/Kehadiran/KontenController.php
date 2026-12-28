<?php

namespace App\Http\Controllers\Admin\SubBisnis\Kehadiran;

use App\Http\Controllers\Controller;
use App\Models\FeeSettings;
use App\Models\KontenRecord;
use App\Models\PresensiUser;
use App\Services\PresensiDatabaseService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KontenController extends Controller
{
    public function __construct(private readonly PresensiDatabaseService $presensiDb)
    {
    }

    public function index(Request $request): View
    {
        $month = $request->string('month')->toString() ?: now('Asia/Jakarta')->format('Y-m');
        $start = Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->startOfMonth()->format('Y-m-d');
        $end = Carbon::createFromFormat('Y-m', $month, 'Asia/Jakarta')->endOfMonth()->format('Y-m-d');

        $settings = FeeSettings::first();
        $rekap = $this->presensiDb->getKontenRekap($month, true);
        $records = KontenRecord::with('user.division')
            ->whereBetween('tanggal', [$start, $end])
            ->orderByDesc('tanggal')
            ->limit(200)
            ->get();

        $users = PresensiUser::with('division')
            ->whereRaw("UPPER(COALESCE(role, '')) != ?", ['DELETED'])
            ->orderBy('name')
            ->get(['id', 'name', 'divisionId']);

        return view('admin.sub-bisnis.kehadiran.konten', [
            'selectedMonth' => $month,
            'settings' => $settings,
            'rekapUsers' => $rekap['data']['data'] ?? [],
            'records' => $records,
            'users' => $users,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'string'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'platform' => ['required', 'string', 'max:50'],
            'jenis' => ['required', 'in:VIDEO,FOTO'],
            'link' => ['nullable', 'string', 'max:500'],
            'views' => ['nullable', 'integer', 'min:0'],
            'is_fyp' => ['nullable', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $settings = FeeSettings::first();
        $feeKonten = $data['jenis'] === 'VIDEO'
            ? (int) ($settings?->feeVideo ?? 15000)
            : (int) ($settings?->feeFoto ?? 5000);
        $fypMinViews = (int) ($settings?->fypMinViews ?? 10000);
        $fypBonus = (int) ($settings?->fypRatePerView ?? 50000);

        $views = (int) ($data['views'] ?? 0);
        $isFyp = ($request->boolean('is_fyp') || $views >= $fypMinViews);
        // Flat 1x FYP bonus per content (never multiplied by views)
        $feeFyp = $isFyp ? $fypBonus : 0;

        KontenRecord::create([
            'id' => (string) Str::uuid(),
            'userId' => $data['user_id'],
            'tanggal' => $data['tanggal'],
            'platform' => trim($data['platform']),
            'jenis' => $data['jenis'],
            'link' => $data['link'] ?? null,
            'feeKonten' => $feeKonten,
            'isFyp' => $isFyp,
            'views' => $views,
            'feeFyp' => $feeFyp,
            'totalFee' => $feeKonten + $feeFyp,
            'catatan' => $data['catatan'] ?? null,
            'createdAt' => now('UTC')->format('Y-m-d H:i:s'),
        ]);

        return back()->with('success', 'Data konten berhasil ditambahkan.');
    }

    public function verifyFyp(Request $request, string $id): RedirectResponse
    {
        $record = KontenRecord::findOrFail($id);
        $settings = FeeSettings::first();
        $fypBonus = (int) ($settings?->fypRatePerView ?? 50000);

        $views = (int) $request->input('views', $record->views);
        $isFyp = $request->boolean('is_fyp', !$record->isFyp);
        $feeFyp = $isFyp ? $fypBonus : 0;

        $record->update([
            'views' => $views,
            'isFyp' => $isFyp,
            'feeFyp' => $feeFyp,
            'totalFee' => (int) $record->feeKonten + $feeFyp,
        ]);

        return back()->with('success', 'Status FYP konten berhasil diperbarui (klaim flat 1x).');
    }

    public function destroy(string $id): RedirectResponse
    {
        KontenRecord::where('id', $id)->delete();

        return back()->with('success', 'Data konten berhasil dihapus.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'fee_video' => ['required', 'integer', 'min:0'],
            'fee_foto' => ['required', 'integer', 'min:0'],
            'fyp_rate' => ['required', 'integer', 'min:0'],
            'fyp_min_views' => ['required', 'integer', 'min:1'],
        ]);

        $settings = FeeSettings::first();
        $payload = [
            'feeVideo' => (int) $data['fee_video'],
            'feeFoto' => (int) $data['fee_foto'],
            'fypRatePerView' => (int) $data['fyp_rate'],
            'fypMinViews' => (int) $data['fyp_min_views'],
            'updatedAt' => now('UTC')->format('Y-m-d H:i:s'),
        ];

        if ($settings) {
            $settings->update($payload);
        } else {
            FeeSettings::create(array_merge(['id' => 'default'], $payload));
        }

        return back()->with('success', 'Pengaturan tarif konten & FYP berhasil disimpan.');
    }
}
