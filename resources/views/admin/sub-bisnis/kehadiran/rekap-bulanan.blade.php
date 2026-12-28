@extends('layouts.app')

@section('title', 'Rekap Bulanan')
@section('breadcrumb', 'Kehadiran / Rekap Bulanan')
@section('page_title', 'Rekap Presensi Bulanan')

@section('content')
<div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-zinc-900">Rekap Presensi ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
            <span class="text-xs text-zinc-500">Periode: <strong>{{ \App\Support\DateId::tanggal($startDate) }} s/d {{ \App\Support\DateId::tanggal($endDate) }}</strong></span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" action="{{ route('admin.presensi.rekap-bulanan') }}" class="flex flex-wrap items-center gap-1.5 text-xs">
                <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                <input type="date" name="start_date" value="{{ $startDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                <span class="text-zinc-400 text-[11px]">s/d</span>
                <input type="date" name="end_date" value="{{ $endDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                <select name="division" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                    <option value="">Semua Divisi</option>
                    @foreach($divisions as $div)
                        <option value="{{ $div }}" {{ $divisionFilter === $div ? 'selected' : '' }}>{{ $div }}</option>
                    @endforeach
                </select>
            </form>

            <a href="{{ route('admin.presensi.rekap-bulanan.export', ['month' => $selectedMonth, 'start_date' => $startDate, 'end_date' => $endDate]) }}" class="px-3.5 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-semibold hover:bg-emerald-700">
                Export Excel / CSV
            </a>

            <div class="inline-flex items-center gap-1 bg-zinc-100 p-1 rounded-xl border border-zinc-200/70">
                <button type="button" onclick="switchRekapMode('matrix')" data-rekap-mode="matrix" class="rekap-mode-btn px-3 py-1 rounded-lg text-[11px] font-semibold bg-zinc-900 text-white cursor-pointer">Harian (1&ndash;31)</button>
                <button type="button" onclick="switchRekapMode('summary')" data-rekap-mode="summary" class="rekap-mode-btn px-3 py-1 rounded-lg text-[11px] font-semibold text-zinc-600 cursor-pointer">Ringkasan</button>
            </div>
        </div>
    </div>

    @if(!empty($monthlyUsers))
        @php
            $matrixDays = array_values(array_filter($monthly['days'] ?? [], fn ($d) => $d >= $startDate && $d <= $endDate));
        @endphp

        <div id="rekap-mode-matrix" class="overflow-x-auto border border-zinc-200 rounded-xl">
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
                                    <td class="px-2 py-1.5 text-center border border-zinc-200 whitespace-nowrap text-zinc-600">{{ $info['overtimeLabel'] ?? '-' }}</td>
                                    <td class="px-2 py-1.5 text-center border border-zinc-200 whitespace-nowrap font-semibold text-blue-600">{{ $info['workDuration'] ?? '-' }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div id="rekap-mode-summary" class="hidden overflow-x-auto">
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
                            <td class="py-2.5 text-center text-amber-600">{{ $sum['totalLateCount'] ?? 0 }}</td>
                            <td class="py-2.5 text-center">{{ ($sum['totalIzin'] ?? 0) + ($sum['totalSakit'] ?? 0) }}</td>
                            <td class="py-2.5 text-center text-zinc-500">{{ $sum['totalOffDays'] ?? 0 }}</td>
                            <td class="py-2.5 text-center text-rose-600">{{ $sum['totalAbsent'] ?? 0 }}</td>
                            <td class="py-2.5 text-center">{{ $sum['totalOvertimeDays'] ?? 0 }}</td>
                            <td class="py-2.5 text-right font-semibold text-emerald-600">{{ $sum['presencePercent'] ?? 0 }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="p-6 text-center text-xs text-zinc-400">Belum ada data rekap bulanan.</div>
    @endif
</div>
@endsection

@push('scripts')
<script>
function switchRekapMode(mode) {
    document.getElementById('rekap-mode-matrix')?.classList.toggle('hidden', mode !== 'matrix');
    document.getElementById('rekap-mode-summary')?.classList.toggle('hidden', mode !== 'summary');
    document.querySelectorAll('.rekap-mode-btn').forEach(btn => {
        const active = btn.dataset.rekapMode === mode;
        btn.classList.toggle('bg-zinc-900', active);
        btn.classList.toggle('text-white', active);
        btn.classList.toggle('text-zinc-600', !active);
    });
}
</script>
@endpush
