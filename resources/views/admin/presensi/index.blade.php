@extends('layouts.app')

@section('title', 'Monitoring Presensi')
@section('breadcrumb', 'Monitoring Presensi')
@section('page_title', 'Evaluasi & Monitoring Presensi Karyawan')

@section('content')
<!-- Pilih Tanggal & Bulan (otomatis diterapkan saat diubah) -->
<div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
    <form method="GET" action="{{ route('admin.presensi.index') }}" class="flex flex-wrap items-center gap-3">
        <div>
            <label class="block text-[11px] font-semibold text-zinc-500 mb-1">Tanggal Harian</label>
            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-3 py-1.5 text-xs">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-zinc-500 mb-1">Bulan Rekap</label>
            <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-3 py-1.5 text-xs">
        </div>
    </form>
</div>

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

<!-- Sub-Menu Tabs -->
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
        Rekap Bulanan &amp; Konten
    </button>
</div>

<!-- Tab 1: Ringkasan Divisi -->
<div id="tab-divisi" class="presensi-panel bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
    <h2 class="text-sm font-bold text-zinc-900 mb-4">Produktivitas &amp; Kehadiran Per Divisi</h2>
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
    <h2 class="text-sm font-bold text-zinc-900 mb-3">Detail Kehadiran Harian ({{ \App\Support\DateId::tanggal($selectedDate) }})</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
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
                        <td class="py-2.5">{{ \App\Support\DateId::jam($row['inRecord']['timestamp'] ?? null) }}</td>
                        <td class="py-2.5">{{ \App\Support\DateId::jam($row['outRecord']['timestamp'] ?? null) }}</td>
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
<div id="tab-izin" class="presensi-panel hidden bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
    <h2 class="text-sm font-bold text-zinc-900 mb-3">Pengajuan Izin &amp; Sakit</h2>
    @if(!$leaves['ok'])
        <div class="p-3.5 rounded-xl bg-amber-50 text-amber-800 text-xs">{{ $leaves['error'] }}</div>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Nama</th>
                        <th class="py-2.5">Jenis / Alasan</th>
                        <th class="py-2.5 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse(array_slice($leaves['items'], 0, 25) as $lv)
                        <tr>
                            <td class="py-2.5 font-medium text-zinc-800">{{ $lv['user']['name'] ?? $lv['name'] ?? '-' }}</td>
                            <td class="py-2.5 text-zinc-600">{{ $lv['type'] ?? $lv['reason'] ?? '-' }}</td>
                            <td class="py-2.5 text-right"><span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 font-medium">{{ $lv['status'] ?? 'PENDING' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-zinc-400">Tidak ada pengajuan izin.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Tab 4: Rekap Bulanan & Konten -->
<div id="tab-bulanan" class="presensi-panel hidden bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-zinc-900">Rekap Bulanan &amp; Konten ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
        @if(!empty($monthly['periodLabel']))
            <span class="text-xs text-zinc-500">Periode: {{ \App\Support\DateId::rentang($monthly['periodLabel']) }}</span>
        @endif
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
        <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200/70">
            <div class="text-zinc-500">Periode Rekap</div>
            <div class="font-bold text-zinc-900 mt-1">{{ isset($konten['data']['startDate']) ? \App\Support\DateId::tanggal($konten['data']['startDate']) . ' s/d ' . \App\Support\DateId::tanggal($konten['data']['endDate'] ?? null) : \App\Support\DateId::rentang($monthly['periodLabel'] ?? $selectedMonth) }}</div>
        </div>
        <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200/70">
            <div class="text-zinc-500">Jumlah Hari</div>
            <div class="font-bold text-zinc-900 mt-1">{{ $konten['data']['daysInMonth'] ?? count($monthly['days'] ?? []) }} Hari</div>
        </div>
        <div class="p-4 rounded-xl bg-zinc-50 border border-zinc-200/70">
            <div class="text-zinc-500">Karyawan Aktif Bulanan</div>
            <div class="font-bold text-zinc-900 mt-1">{{ count($monthly['users'] ?? []) }} Orang</div>
        </div>
    </div>

    @if(!empty($monthly['users']))
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Karyawan</th>
                        <th class="py-2.5">Divisi</th>
                        <th class="py-2.5 text-center">Hadir</th>
                        <th class="py-2.5 text-center">Telat</th>
                        <th class="py-2.5 text-center">Izin/Sakit</th>
                        <th class="py-2.5 text-center">Alpha</th>
                        <th class="py-2.5 text-center">Lembur</th>
                        <th class="py-2.5 text-right">Kehadiran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach($monthly['users'] as $mUser)
                        @php $sum = $mUser['summary'] ?? []; @endphp
                        <tr>
                            <td class="py-2.5 font-semibold text-zinc-800">{{ $mUser['user']['name'] ?? '-' }}</td>
                            <td class="py-2.5 text-zinc-500">{{ $mUser['user']['division']['name'] ?? '-' }}</td>
                            <td class="py-2.5 text-center">{{ $sum['totalPresent'] ?? 0 }}/{{ $sum['totalWorkDays'] ?? 0 }}</td>
                            <td class="py-2.5 text-center {{ ($sum['totalLateCount'] ?? 0) > 0 ? 'text-amber-600 font-semibold' : 'text-zinc-400' }}">{{ $sum['totalLateCount'] ?? 0 }}</td>
                            <td class="py-2.5 text-center">{{ ($sum['totalIzin'] ?? 0) + ($sum['totalSakit'] ?? 0) }}</td>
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
    @endif
</div>
@endsection

@push('scripts')
<script>
function switchPresensiTab(tabName) {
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
</script>
@endpush
