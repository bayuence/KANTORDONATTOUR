@extends('layouts.app')

@section('title', 'Monitoring Presensi')
@section('breadcrumb', 'Monitoring Presensi')
@section('page_title', 'Evaluasi & Monitoring Presensi Karyawan')

@section('content')
<div id="presensi-live-root" class="space-y-6">
@if(!$daily['ok'])
    <div class="rounded-2xl bg-amber-50/80 border border-amber-200 p-4 text-xs text-amber-800">
        Peringatan API Presensi Harian: {{ $daily['error'] }}
    </div>
@endif

<!-- KPI Cards -->
<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Skor Kedisiplinan</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $daily['metrics']['discipline_score'] ?? 0 }}%</div>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Hadir Hari Ini</div>
        <div class="text-2xl font-bold text-zinc-900 mt-1">{{ $daily['summary']['totalPresent'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Tepat Waktu</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $daily['summary']['totalOnTime'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Terlambat</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $daily['summary']['totalLate'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Tidak Hadir / Alpha</div>
        <div class="text-2xl font-bold text-rose-600 mt-1">{{ $daily['summary']['totalAbsent'] ?? 0 }}</div>
    </div>
</div>

<!-- Sub-Menu Tabs (Rekap Bulanan & Rekap Konten Dipisah) -->
<div class="flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-1.5 bg-zinc-200/60 p-1.5 rounded-2xl w-fit">
        <button type="button" onclick="switchPresensiTab('divisi')" data-tab="divisi" class="presensi-tab px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer bg-white text-zinc-900 shadow-xs">
            Per Divisi ({{ count($daily['divisions'] ?? []) }})
        </button>
        <button type="button" onclick="switchPresensiTab('harian')" data-tab="harian" class="presensi-tab px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-zinc-600 hover:text-zinc-900">
            Kehadiran Harian ({{ count($daily['items'] ?? []) }})
        </button>
        <button type="button" onclick="switchPresensiTab('izin')" data-tab="izin" class="presensi-tab px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-zinc-600 hover:text-zinc-900">
            Izin &amp; Sakit ({{ count($leaves['items'] ?? []) }})
        </button>
        <button type="button" onclick="switchPresensiTab('bulanan')" data-tab="bulanan" class="presensi-tab px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-zinc-600 hover:text-zinc-900">
            Rekap Bulanan ({{ count($monthlyUsers) }})
        </button>
        <button type="button" onclick="switchPresensiTab('konten')" data-tab="konten" class="presensi-tab px-4 py-2 rounded-xl text-xs font-semibold transition cursor-pointer text-zinc-600 hover:text-zinc-900">
            Rekap Konten ({{ count($kontenUsers) }})
        </button>
    </div>
    <div class="flex items-center gap-2 text-[11px] text-zinc-500">
        <span class="inline-block w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
        <span>Live &bull; <span id="presensi-last-sync">{{ \Carbon\Carbon::now('Asia/Jakarta')->format('H:i:s') }}</span> WIB</span>
    </div>
</div>

<!-- Tab 1: Ringkasan Divisi -->
<div id="tab-divisi" class="presensi-panel bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <h2 class="text-sm font-bold text-zinc-900">Produktivitas &amp; Kehadiran Per Divisi ({{ \App\Support\DateId::tanggal($selectedDate) }})</h2>
        <form method="GET" action="{{ route('admin.presensi.index') }}" class="flex items-center gap-2 text-xs">
            <input type="hidden" name="tab" value="divisi">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="hidden" name="start_date" value="{{ $startDate }}">
            <input type="hidden" name="end_date" value="{{ $endDate }}">
            <label class="text-[11px] font-semibold text-zinc-500">Tanggal:</label>
            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
        </form>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5">
        @forelse($daily['divisions'] as $div)
            <div class="p-4 rounded-2xl bg-zinc-50 border border-zinc-200/60">
                <div class="flex justify-between text-xs font-semibold">
                    <span class="text-zinc-800">{{ $div['name'] }}</span>
                    <span class="text-emerald-600">{{ $div['attendance_rate'] }}%</span>
                </div>
                <div class="w-full h-2 bg-zinc-200 rounded-full mt-2.5 overflow-hidden">
                    <div class="h-full bg-zinc-800 rounded-full" style="width: {{ min(100, $div['attendance_rate']) }}%"></div>
                </div>
                <div class="flex justify-between text-[11px] text-zinc-500 mt-2">
                    <span>Hadir: {{ $div['present'] }}/{{ $div['total'] }}</span>
                    <span>Telat: {{ $div['late'] }} &bull; Lembur: {{ $div['overtime'] }}</span>
                </div>
            </div>
        @empty
            <p class="text-xs text-zinc-400">Tidak ada data divisi.</p>
        @endforelse
    </div>
</div>

<!-- Tab 2: Detail Kehadiran Harian -->
<div id="tab-harian" class="presensi-panel hidden bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
        <h2 class="text-sm font-bold text-zinc-900">Detail Kehadiran Harian ({{ \App\Support\DateId::tanggal($selectedDate) }})</h2>
        <form method="GET" action="{{ route('admin.presensi.index') }}" class="flex items-center gap-2 text-xs">
            <input type="hidden" name="tab" value="harian">
            <input type="hidden" name="month" value="{{ $selectedMonth }}">
            <input type="hidden" name="start_date" value="{{ $startDate }}">
            <input type="hidden" name="end_date" value="{{ $endDate }}">
            <label class="text-[11px] font-semibold text-zinc-500">Tanggal:</label>
            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
        </form>
    </div>
    <div class="overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr>
                    <th class="py-2.5">Karyawan</th>
                    <th class="py-2.5">Divisi</th>
                    <th class="py-2.5">Masuk</th>
                    <th class="py-2.5">Pulang</th>
                    <th class="py-2.5 text-right">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse($daily['items'] as $row)
                    <tr>
                        <td class="py-2.5 font-semibold text-zinc-800">{{ $row['user']['name'] ?? '-' }}</td>
                        <td class="py-2.5 text-zinc-500">{{ $row['user']['division']['name'] ?? '-' }}</td>
                        <td class="py-2.5">
                            <div class="inline-flex items-center gap-2">
                                <span>{{ \App\Support\DateId::jam($row['inRecord']['timestamp'] ?? null) }}</span>
                                @if(!empty($row['inRecord']['id']))
                                    <button type="button" onclick="openPresensiPhoto('attendance', @js($row['inRecord']['id']), @js(($row['user']['name'] ?? '-') . ' — Foto Masuk'))" class="px-2 py-0.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-[11px] font-semibold text-zinc-700 cursor-pointer transition">Foto</button>
                                @endif
                            </div>
                        </td>
                        <td class="py-2.5">
                            <div class="inline-flex items-center gap-2">
                                <span>{{ \App\Support\DateId::jam($row['outRecord']['timestamp'] ?? null) }}</span>
                                @if(!empty($row['outRecord']['id']))
                                    <button type="button" onclick="openPresensiPhoto('attendance', @js($row['outRecord']['id']), @js(($row['user']['name'] ?? '-') . ' — Foto Pulang'))" class="px-2 py-0.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-[11px] font-semibold text-zinc-700 cursor-pointer transition">Foto</button>
                                @endif
                            </div>
                        </td>
                        <td class="py-2.5 text-right">
                            @if(!empty($row['inRecord']))
                                @if(!empty($row['isLate']))
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">Terlambat ({{ round(($row['lateSeconds'] ?? 0)/60) }}m)</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Tepat Waktu</span>
                                @endif
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-600">Belum/Tidak Hadir</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-zinc-400">Belum ada data kehadiran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 3: Pengajuan Izin & Sakit -->
<div id="tab-izin" class="presensi-panel hidden bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-3">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-zinc-900">Pengajuan Izin &amp; Sakit</h2>
        <div class="inline-flex items-center gap-1 bg-zinc-100 p-1 rounded-xl border border-zinc-200/70">
            <button type="button" onclick="filterIzinScope('month')" data-izin-scope="month" class="izin-scope-btn px-3 py-1 rounded-lg text-[11px] font-semibold bg-zinc-900 text-white cursor-pointer transition">
                Bulan Ini ({{ \App\Support\DateId::bulan($selectedMonth) }})
            </button>
            <button type="button" onclick="filterIzinScope('all')" data-izin-scope="all" class="izin-scope-btn px-3 py-1 rounded-lg text-[11px] font-semibold text-zinc-600 hover:text-zinc-900 cursor-pointer transition">
                Semua Bulan ({{ count($leaves['items']) }})
            </button>
        </div>
    </div>
    @if(!$leaves['ok'])
        <div class="p-3.5 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $leaves['error'] }}</div>
    @else
        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Tanggal</th>
                        <th class="py-2.5">Nama</th>
                        <th class="py-2.5">Jenis / Alasan</th>
                        <th class="py-2.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($leaves['items'] as $lv)
                        @php
                            $reqDate = (string) ($lv['requestDate'] ?? '');
                            $reqMonth = substr($reqDate, 0, 7);
                            $isCurrentMonth = $reqMonth === $selectedMonth;
                        @endphp
                        <tr class="izin-row {{ $isCurrentMonth ? '' : 'hidden' }}" data-month="{{ $reqMonth }}">
                            <td class="py-2.5 text-zinc-600 whitespace-nowrap" data-sort="{{ $reqDate }}">
                                {{ $reqDate !== '' ? \App\Support\DateId::tanggal($reqDate) : '-' }}
                            </td>
                            <td class="py-2.5 font-medium text-zinc-800">
                                {{ $lv['user']['name'] ?? $lv['name'] ?? '-' }}
                                @if(!empty($lv['user']['division']) && $lv['user']['division'] !== '-')
                                    <span class="text-[11px] font-normal text-zinc-400">&bull; {{ $lv['user']['division'] }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 text-zinc-600">
                                <span class="font-medium text-zinc-800">{{ ucfirst((string) ($lv['type'] ?? '-')) }}</span>
                                @if(!empty($lv['reason']))
                                    <span class="text-zinc-400"> &mdash; {{ $lv['reason'] }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 text-right whitespace-nowrap space-x-1.5">
                                @if(!empty($lv['id']))
                                    <button type="button" onclick="openPresensiPhoto('leave', @js($lv['id']), @js(($lv['user']['name'] ?? '-') . ' — Bukti ' . ucfirst((string) ($lv['type'] ?? 'Izin'))))" class="px-2 py-0.5 rounded-lg bg-zinc-100 hover:bg-zinc-200 text-[11px] font-semibold text-zinc-700 cursor-pointer transition">Foto</button>
                                @endif
                                <span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 font-medium">{{ $lv['status'] ?? 'PENDING' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-zinc-400">Tidak ada pengajuan izin.</td></tr>
                    @endforelse
                    <tr id="izin-empty-month" class="hidden">
                        <td colspan="4" class="py-6 text-center text-zinc-400">Tidak ada pengajuan izin/sakit pada bulan ini.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Tab 4: Rekap Bulanan (Terpisah & Mendukung Custom Rentang Tanggal) -->
<div id="tab-bulanan" class="presensi-panel hidden bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-zinc-900">Rekap Presensi ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
            <span class="text-xs text-zinc-500">Periode aktif: <strong>{{ \App\Support\DateId::tanggal($startDate) }} s/d {{ \App\Support\DateId::tanggal($endDate) }}</strong></span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.presensi.index') }}" class="flex flex-wrap items-center gap-1.5 text-xs">
                <input type="hidden" name="tab" value="bulanan">
                <input type="hidden" name="date" value="{{ $selectedDate }}">
                <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" title="Bulan" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
                <input type="date" name="start_date" value="{{ $startDate }}" onchange="this.form.submit()" title="Dari Tanggal" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
                <span class="text-zinc-400 text-[11px]">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}" onchange="this.form.submit()" title="Sampai Tanggal" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
            </form>
            <div class="inline-flex items-center gap-1 bg-zinc-100 p-1 rounded-xl border border-zinc-200/70">
                <button type="button" onclick="switchBulananMode('matrix')" data-bulanan-mode="matrix" class="bulanan-mode-btn px-3 py-1 rounded-lg text-[11px] font-semibold bg-zinc-900 text-white cursor-pointer transition">
                    Rekap Harian (1&ndash;31)
                </button>
                <button type="button" onclick="switchBulananMode('summary')" data-bulanan-mode="summary" class="bulanan-mode-btn px-3 py-1 rounded-lg text-[11px] font-semibold text-zinc-600 hover:text-zinc-900 cursor-pointer transition">
                    Ringkasan Angka
                </button>
            </div>
        </div>
    </div>

    @if(!empty($monthlyUsers))
        @php
            $matrixDays = array_values(array_filter(
                $monthly['days'] ?? [],
                fn ($d) => $d >= $startDate && $d <= $endDate
            ));
        @endphp

        <!-- Sub-view 1: Matriks Rekap Presensi ala Google Sheet -->
        <div id="bulanan-mode-matrix" class="overflow-x-auto border border-zinc-200 rounded-xl">
            <table class="w-max min-w-full text-[11px] border-collapse">
                <thead>
                    <tr class="bg-slate-900 text-white">
                        <th rowspan="2" style="position: sticky; left: 0; z-index: 20; min-width: 38px; width: 38px;" class="bg-slate-900 px-2 py-2 text-center border border-slate-700">No</th>
                        <th rowspan="2" style="position: sticky; left: 38px; z-index: 20; box-shadow: 4px 0 8px -4px rgba(0,0,0,0.25);" class="bg-slate-900 px-3 py-2 text-left border border-slate-700 min-w-[120px]">Nama</th>
                        <th rowspan="2" class="px-3 py-2 text-left border border-slate-700 min-w-[100px]">Divisi</th>
                        @foreach($matrixDays as $mDay)
                            @php $dayShort = \Carbon\Carbon::parse($mDay)->locale('id')->isoFormat('D MMM'); @endphp
                            <th colspan="4" class="px-2 py-1.5 text-center font-bold border border-slate-700 whitespace-nowrap">{{ $dayShort }}</th>
                        @endforeach
                    </tr>
                    <tr class="bg-blue-700 text-white">
                        @foreach($matrixDays as $mDay)
                            <th class="px-2 py-1 text-center font-semibold border border-blue-600 min-w-[78px]">IN</th>
                            <th class="px-2 py-1 text-center font-semibold border border-blue-600 min-w-[78px]">OUT</th>
                            <th class="px-2 py-1 text-center font-semibold border border-blue-600 min-w-[58px]">Lembur</th>
                            <th class="px-2 py-1 text-center font-semibold border border-blue-600 min-w-[78px]">Waktu</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200">
                    @foreach($monthlyUsers as $idx => $mUser)
                        @php $dMap = $mUser['dailyData'] ?? []; @endphp
                        <tr class="hover:bg-zinc-50/70">
                            <td style="position: sticky; left: 0; z-index: 10; min-width: 38px; width: 38px;" class="bg-white px-2 py-2 text-center text-zinc-500 border border-zinc-200">{{ $idx + 1 }}</td>
                            <td style="position: sticky; left: 38px; z-index: 10; box-shadow: 4px 0 8px -4px rgba(15,23,42,0.12);" class="bg-white px-3 py-2 font-semibold text-zinc-900 border border-zinc-200 whitespace-nowrap">{{ $mUser['user']['name'] ?? '-' }}</td>
                            <td class="px-3 py-2 text-zinc-600 border border-zinc-200 whitespace-nowrap">{{ $mUser['user']['division']['name'] ?? '-' }}</td>

                            @foreach($matrixDays as $mDay)
                                @php
                                    $info = $dMap[$mDay] ?? [];
                                    $st = strtolower((string) ($info['status'] ?? ''));
                                @endphp
                                @if(!empty($info['isOff']) || $st === 'off')
                                    <td colspan="4" class="px-2 py-2 text-center font-semibold bg-emerald-100/80 text-emerald-800 border border-zinc-200">OFF</td>
                                @elseif($st === 'izin')
                                    <td colspan="4" class="px-2 py-2 text-center font-semibold bg-amber-50 text-amber-800 border border-zinc-200">Izin</td>
                                @elseif($st === 'sakit')
                                    <td colspan="4" class="px-2 py-2 text-center font-semibold bg-sky-50 text-sky-800 border border-zinc-200">Sakit</td>
                                @elseif($st === 'upcoming')
                                    <td colspan="4" class="px-2 py-2 text-center text-zinc-300 border border-zinc-200">-</td>
                                @elseif(empty($info['inTime']) && $st === 'absent')
                                    <td colspan="4" class="px-2 py-2 text-center font-semibold bg-rose-50 text-rose-700 border border-zinc-200">Tidak Hadir</td>
                                @else
                                    <td class="px-2 py-1.5 text-center border border-zinc-200 whitespace-nowrap leading-tight">
                                        <div class="font-medium text-zinc-900">{{ $info['inTime'] ?? '-' }}</div>
                                        @if(!empty($info['inDelta']))
                                            <div class="text-[10px] {{ str_starts_with($info['inDelta'], '+') ? 'text-zinc-500' : 'text-emerald-600' }}">{{ $info['inDelta'] }}</div>
                                        @endif
                                    </td>
                                    <td class="px-2 py-1.5 text-center border border-zinc-200 whitespace-nowrap leading-tight">
                                        <div class="font-medium text-zinc-900">{{ $info['outTime'] ?? '-' }}</div>
                                        @if(!empty($info['outDelta']))
                                            <div class="text-[10px] {{ $info['outDelta'] === 'Normal' ? 'text-zinc-500' : 'text-amber-600' }}">{{ $info['outDelta'] }}</div>
                                        @endif
                                    </td>
                                    <td class="px-2 py-1.5 text-center border border-zinc-200 whitespace-nowrap text-zinc-600">
                                        {{ $info['overtimeLabel'] ?? '-' }}
                                    </td>
                                    <td class="px-2 py-1.5 text-center border border-zinc-200 whitespace-nowrap font-semibold text-blue-600">
                                        {{ $info['workDuration'] ?? '-' }}
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Sub-view 2: Ringkasan Angka Bulanan -->
        <div id="bulanan-mode-summary" class="hidden overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Karyawan</th>
                        <th class="py-2.5">Divisi</th>
                        <th class="py-2.5 text-center">Hadir</th>
                        <th class="py-2.5 text-center">Telat</th>
                        <th class="py-2.5 text-center">Izin/Sakit</th>
                        <th class="py-2.5 text-center">Libur</th>
                        <th class="py-2.5 text-center">Alpha</th>
                        <th class="py-2.5 text-center">Lembur</th>
                        <th class="py-2.5 text-right">Kehadiran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach($monthlyUsers as $mUser)
                        @php $sum = $mUser['summary'] ?? []; @endphp
                        <tr>
                            <td class="py-2.5 font-semibold text-zinc-800">{{ $mUser['user']['name'] ?? '-' }}</td>
                            <td class="py-2.5 text-zinc-500">{{ $mUser['user']['division']['name'] ?? '-' }}</td>
                            <td class="py-2.5 text-center">{{ $sum['totalPresent'] ?? 0 }}/{{ $sum['totalWorkDays'] ?? 0 }}</td>
                            <td class="py-2.5 text-center {{ ($sum['totalLateCount'] ?? 0) > 0 ? 'text-amber-600 font-semibold' : 'text-zinc-400' }}">{{ $sum['totalLateCount'] ?? 0 }}</td>
                            <td class="py-2.5 text-center">{{ ($sum['totalIzin'] ?? 0) + ($sum['totalSakit'] ?? 0) }}</td>
                            <td class="py-2.5 text-center text-zinc-500">{{ $sum['totalOffDays'] ?? 0 }}</td>
                            <td class="py-2.5 text-center {{ ($sum['totalAbsent'] ?? 0) > 0 ? 'text-rose-600 font-semibold' : 'text-zinc-400' }}">{{ $sum['totalAbsent'] ?? 0 }}</td>
                            <td class="py-2.5 text-center">{{ $sum['totalOvertimeDays'] ?? 0 }}</td>
                            <td class="py-2.5 text-right font-semibold text-emerald-600">{{ $sum['presencePercent'] ?? 0 }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @elseif(!$monthly['ok'])
        <div class="p-3.5 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $monthly['error'] }}</div>
    @else
        <div class="p-6 text-center text-xs text-zinc-400">Belum ada data rekap bulanan.</div>
    @endif
</div>

<!-- Tab 5: Rekap Konten (Terpisah & Mendukung Custom Rentang Tanggal) -->
<div id="tab-konten" class="presensi-panel hidden bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-zinc-900">Rekap Produktivitas Konten ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
            <span class="text-xs text-zinc-500">Periode aktif: <strong>{{ \App\Support\DateId::tanggal($startDate) }} s/d {{ \App\Support\DateId::tanggal($endDate) }}</strong></span>
        </div>
        <form method="GET" action="{{ route('admin.presensi.index') }}" class="flex flex-wrap items-center gap-1.5 text-xs">
            <input type="hidden" name="tab" value="konten">
            <input type="hidden" name="date" value="{{ $selectedDate }}">
            <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" title="Bulan" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
            <input type="date" name="start_date" value="{{ $startDate }}" onchange="this.form.submit()" title="Dari Tanggal" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
            <span class="text-zinc-400 text-[11px]">s/d</span>
            <input type="date" name="end_date" value="{{ $endDate }}" onchange="this.form.submit()" title="Sampai Tanggal" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
        </form>
    </div>

    @if(!$konten['ok'])
        <div class="p-3.5 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $konten['error'] }}</div>
    @elseif(!empty($kontenUsers))
        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Kreator / Karyawan</th>
                        <th class="py-2.5">Divisi</th>
                        <th class="py-2.5 text-center">Total Konten</th>
                        <th class="py-2.5 text-center">Video</th>
                        <th class="py-2.5 text-center">Foto</th>
                        <th class="py-2.5 text-center">FYP</th>
                        <th class="py-2.5 text-right">Total Views</th>
                        <th class="py-2.5 text-right">Total Fee</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach($kontenUsers as $kUser)
                        <tr>
                            <td class="py-2.5 font-semibold text-zinc-800">{{ $kUser['nama'] ?? '-' }}</td>
                            <td class="py-2.5 text-zinc-500">{{ $kUser['divisi'] ?? '-' }}</td>
                            <td class="py-2.5 text-center font-bold text-zinc-900">{{ $kUser['totalKonten'] ?? 0 }}</td>
                            <td class="py-2.5 text-center">{{ $kUser['totalVideo'] ?? 0 }}</td>
                            <td class="py-2.5 text-center">{{ $kUser['totalFoto'] ?? 0 }}</td>
                            <td class="py-2.5 text-center font-semibold text-emerald-600">{{ $kUser['totalFyp'] ?? 0 }}</td>
                            <td class="py-2.5 text-right">{{ number_format($kUser['totalViews'] ?? 0, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right font-semibold text-zinc-900">Rp {{ number_format($kUser['totalFee'] ?? 0, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-6 text-center text-xs text-zinc-400">Belum ada data rekap konten pada periode ini.</div>
    @endif
</div>
</div>

<!-- Modal Preview Foto Presensi / Izin -->
<div id="presensi-photo-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if (event.target === this) closePresensiPhoto()">
    <div class="bg-white rounded-2xl border border-zinc-200 shadow-2xl w-full max-w-md p-5 space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h3 id="presensi-photo-title" class="text-sm font-bold text-zinc-900 truncate">Foto Presensi</h3>
            <button type="button" onclick="closePresensiPhoto()" class="text-zinc-400 hover:text-zinc-700 text-lg cursor-pointer">&times;</button>
        </div>
        <div id="presensi-photo-body" class="rounded-xl bg-zinc-100 min-h-[220px] flex items-center justify-center overflow-hidden text-xs text-zinc-500">
            Memuat foto...
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
let activePresensiTab = 'divisi';
let activeIzinScope = 'month';
let activeBulananMode = 'matrix';

function switchBulananMode(mode) {
    activeBulananMode = mode;
    const matrixEl = document.getElementById('bulanan-mode-matrix');
    const summaryEl = document.getElementById('bulanan-mode-summary');
    if (matrixEl) matrixEl.classList.toggle('hidden', mode !== 'matrix');
    if (summaryEl) summaryEl.classList.toggle('hidden', mode !== 'summary');

    document.querySelectorAll('.bulanan-mode-btn').forEach(btn => {
        const active = btn.dataset.bulananMode === mode;
        btn.classList.toggle('bg-zinc-900', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-zinc-600', !active);
    });
}

function switchPresensiTab(tabName) {
    activePresensiTab = tabName;
    document.querySelectorAll('.presensi-panel').forEach(panel => {
        panel.classList.add('hidden');
    });
    document.querySelectorAll('.presensi-tab').forEach(btn => {
        btn.classList.remove('bg-white', 'text-zinc-900', 'shadow-xs');
        btn.classList.add('text-zinc-600');
    });

    const activePanel = document.getElementById('tab-' + tabName);
    const activeBtn = document.querySelector(`.presensi-tab[data-tab="${tabName}"]`);
    if (activePanel) activePanel.classList.remove('hidden');
    if (activeBtn) {
        activeBtn.classList.add('bg-white', 'text-zinc-900', 'shadow-xs');
        activeBtn.classList.remove('text-zinc-600');
    }
}

function filterIzinScope(scope) {
    activeIzinScope = scope;
    const selectedMonth = @json($selectedMonth);
    let visibleCount = 0;

    document.querySelectorAll('.izin-row').forEach(row => {
        const show = (scope === 'all') || (row.dataset.month === selectedMonth);
        row.classList.toggle('hidden', !show);
        if (show) visibleCount++;
    });

    const emptyRow = document.getElementById('izin-empty-month');
    if (emptyRow) {
        emptyRow.classList.toggle('hidden', visibleCount > 0 || document.querySelectorAll('.izin-row').length === 0);
    }

    document.querySelectorAll('.izin-scope-btn').forEach(btn => {
        const active = btn.dataset.izinScope === scope;
        btn.classList.toggle('bg-zinc-900', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-zinc-600', !active);
    });
}

document.addEventListener('app:live-updated', () => {
    switchPresensiTab(activePresensiTab);
    filterIzinScope(activeIzinScope);
    switchBulananMode(activeBulananMode);
    const syncEl = document.getElementById('presensi-last-sync');
    if (syncEl) {
        syncEl.textContent = new Date().toLocaleTimeString('id-ID', {
            timeZone: 'Asia/Jakarta',
            hour12: false,
        }).replace(/\./g, ':');
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const urlTab = new URLSearchParams(window.location.search).get('tab');
    if (urlTab && document.getElementById('tab-' + urlTab)) {
        switchPresensiTab(urlTab);
    }
    filterIzinScope('month');
});

async function openPresensiPhoto(type, id, title) {
    const modal = document.getElementById('presensi-photo-modal');
    const titleEl = document.getElementById('presensi-photo-title');
    const bodyEl = document.getElementById('presensi-photo-body');
    titleEl.textContent = title || 'Foto Presensi';
    bodyEl.innerHTML = '<span>Memuat foto...</span>';
    modal.classList.remove('hidden');

    try {
        const res = await fetch(`{{ url('/kantor/presensi/foto') }}/${type}/${encodeURIComponent(id)}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const data = await res.json();
        if (!res.ok || !data?.photo) {
            bodyEl.innerHTML = `<span class="text-zinc-500">${data?.message || 'Foto bukti tidak tersedia.'}</span>`;
            return;
        }
        const img = document.createElement('img');
        img.src = data.photo;
        img.alt = title || 'Foto Presensi';
        img.className = 'w-full max-h-[70vh] object-contain rounded-xl';
        bodyEl.innerHTML = '';
        bodyEl.appendChild(img);
    } catch (_) {
        bodyEl.innerHTML = '<span class="text-rose-600">Gagal memuat foto.</span>';
    }
}

function closePresensiPhoto() {
    document.getElementById('presensi-photo-modal').classList.add('hidden');
}
</script>
@endpush
