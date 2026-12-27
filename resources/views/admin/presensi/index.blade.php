@extends('layouts.app')

@section('title', 'Monitoring Presensi')
@section('breadcrumb', 'Monitoring Presensi')
@section('page_title', 'Evaluasi & Monitoring Presensi Karyawan')

@section('content')
<!-- Filter Bar -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-sm flex flex-wrap items-center justify-between gap-4">
    <form method="GET" action="{{ route('admin.presensi.index') }}" class="flex flex-wrap items-center gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-slate-500">Tanggal Harian</label>
            <input type="date" name="date" value="{{ $selectedDate }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-500">Bulan Rekap</label>
            <input type="month" name="month" value="{{ $selectedMonth }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs">
        </div>
        <div class="pt-4 flex gap-2">
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">Terapkan Filter</button>
            <a href="{{ route('admin.presensi.index', ['date' => $selectedDate, 'month' => $selectedMonth, 'refresh' => 1]) }}" class="px-3.5 py-1.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-xs font-semibold hover:bg-amber-100">Refresh Live API</a>
        </div>
    </form>

    <div class="text-xs text-slate-500">
        Sumber: <span class="font-semibold text-slate-700">presensidonattour.vercel.app</span>
    </div>
</div>

@if(!$daily['ok'])
    <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 text-xs text-amber-800">
        Peringatan API Presensi Harian: {{ $daily['error'] }}
    </div>
@endif

<!-- KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Skor Kedisiplinan</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $daily['metrics']['discipline_score'] ?? 0 }}%</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Hadir Hari Ini</div>
        <div class="text-2xl font-bold text-slate-900 mt-1">{{ $daily['summary']['totalPresent'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Tepat Waktu</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $daily['summary']['totalOnTime'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Terlambat</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $daily['summary']['totalLate'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Tidak Hadir / Alpha</div>
        <div class="text-2xl font-bold text-rose-600 mt-1">{{ $daily['summary']['totalAbsent'] ?? 0 }}</div>
    </div>
</div>

<!-- Division Productivity & Daily Attendance List -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Produktivitas &amp; Kehadiran Per Divisi</h2>
        <div class="space-y-3">
            @forelse($daily['divisions'] as $div)
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="flex justify-between text-xs font-semibold">
                        <span class="text-slate-800">{{ $div['name'] }}</span>
                        <span class="text-emerald-600">{{ $div['attendance_rate'] }}%</span>
                    </div>
                    <div class="w-full h-2 bg-slate-200 rounded-full mt-2 overflow-hidden">
                        <div class="h-full bg-amber-500 rounded-full" style="width: {{ min(100, $div['attendance_rate']) }}%"></div>
                    </div>
                    <div class="flex justify-between text-[11px] text-slate-500 mt-1.5">
                        <span>Hadir: {{ $div['present'] }}/{{ $div['total'] }}</span>
                        <span>Telat: {{ $div['late'] }} &bull; Lembur: {{ $div['overtime'] }}</span>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400">Tidak ada data divisi.</p>
            @endforelse
        </div>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Detail Kehadiran Harian ({{ $selectedDate }})</h2>
        <div class="overflow-x-auto max-h-[420px]">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-500 border-b border-slate-200 sticky top-0 bg-white">
                    <tr>
                        <th class="py-2">Karyawan</th>
                        <th class="py-2">Divisi</th>
                        <th class="py-2">Masuk</th>
                        <th class="py-2">Pulang</th>
                        <th class="py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($daily['items'] as $row)
                        <tr>
                            <td class="py-2 font-semibold text-slate-800">{{ $row['user']['name'] ?? '-' }}</td>
                            <td class="py-2 text-slate-500">{{ $row['user']['division']['name'] ?? '-' }}</td>
                            <td class="py-2">{{ !empty($row['inRecord']['timestamp']) ? \Carbon\Carbon::parse($row['inRecord']['timestamp'])->format('H:i') : '-' }}</td>
                            <td class="py-2">{{ !empty($row['outRecord']['timestamp']) ? \Carbon\Carbon::parse($row['outRecord']['timestamp'])->format('H:i') : '-' }}</td>
                            <td class="py-2">
                                @if(!empty($row['inRecord']))
                                    @if(!empty($row['isLate']))
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">Terlambat ({{ round(($row['lateSeconds'] ?? 0)/60) }}m)</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Tepat Waktu</span>
                                    @endif
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">Belum/Tidak Hadir</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-400">Belum ada data kehadiran.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Leave Requests & Konten Rekap -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Pengajuan Izin &amp; Sakit (/api/leave-requests)</h2>
        @if(!$leaves['ok'])
            <div class="p-3 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $leaves['error'] }}</div>
        @else
            <div class="overflow-x-auto max-h-64">
                <table class="w-full text-left text-xs">
                    <thead class="text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="py-2">Nama</th>
                            <th class="py-2">Jenis</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse(array_slice($leaves['items'], 0, 15) as $lv)
                            <tr>
                                <td class="py-2 font-medium">{{ $lv['user']['name'] ?? $lv['name'] ?? '-' }}</td>
                                <td class="py-2">{{ $lv['type'] ?? $lv['reason'] ?? '-' }}</td>
                                <td class="py-2"><span class="px-2 py-0.5 rounded bg-slate-100">{{ $lv['status'] ?? 'PENDING' }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="py-4 text-center text-slate-400">Tidak ada pengajuan izin.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Rekap Konten Bulanan ({{ $selectedMonth }})</h2>
        @if(!$konten['ok'])
            <div class="p-3 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $konten['error'] }}</div>
        @else
            <div class="text-xs text-slate-600 space-y-2">
                <p>Periode: <strong>{{ $konten['data']['startDate'] ?? '-' }}</strong> s/d <strong>{{ $konten['data']['endDate'] ?? '-' }}</strong> ({{ $konten['data']['daysInMonth'] ?? 0 }} hari)</p>
                <p>Total Karyawan Rekap Bulanan: <strong>{{ count($monthly['users'] ?? []) }}</strong> karyawan aktif.</p>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-[11px] text-slate-500">
                    Endpoint <code class="text-slate-700">/api/konten/rekap</code> &amp; <code class="text-slate-700">/api/reports/monthly-detail</code> terhubung aktif.
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
