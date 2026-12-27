@extends('layouts.app')

@section('title', 'Dashboard Induk')
@section('breadcrumb', 'Dashboard Induk')
@section('page_title', 'Executive Overview — 3 Sub-Bisnis Donattour')

@section('content')
<!-- Top 3 Sub-Business Executive KPIs -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-5">
    <!-- 1. Presensi & SDM -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">1. Presensi &amp; SDM</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $presensiDaily['ok'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                {{ $presensiDaily['ok'] ? 'Live API' : 'Offline' }}
            </span>
        </div>
        <div class="mt-3 flex items-baseline gap-2">
            <span class="text-3xl font-bold text-slate-900">{{ $presensiDaily['summary']['totalPresent'] ?? 0 }}</span>
            <span class="text-sm text-slate-500">/ {{ $presensiDaily['metrics']['active_employees'] ?? ($presensiDaily['summary']['totalUsers'] ?? 0) }} hadir hari ini</span>
        </div>
        <div class="mt-4 grid grid-cols-3 gap-2 pt-3 border-t border-slate-100 text-xs">
            <div>
                <div class="text-slate-400">Disiplin</div>
                <div class="font-bold text-emerald-600">{{ $presensiDaily['metrics']['discipline_score'] ?? 0 }}%</div>
            </div>
            <div>
                <div class="text-slate-400">Terlambat</div>
                <div class="font-bold text-amber-600">{{ $presensiDaily['summary']['totalLate'] ?? 0 }} org</div>
            </div>
            <div>
                <div class="text-slate-400">Lembur</div>
                <div class="font-bold text-slate-700">{{ $presensiDaily['summary']['totalOvertime'] ?? 0 }} org</div>
            </div>
        </div>
        <a href="{{ route('admin.presensi.index') }}" class="mt-4 inline-flex items-center text-xs font-semibold text-amber-600 hover:text-amber-700">
            Buka Evaluasi Presensi &rarr;
        </a>
    </div>

    <!-- 2. Kasir / Penjualan (POS) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">2. Kasir &amp; Penjualan (POS)</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700">
                {{ $kasirSummary['active_outlets'] }} Outlet
            </span>
        </div>
        <div class="mt-3">
            <div class="text-2xl font-bold text-slate-900">Rp {{ number_format($kasirSummary['today_revenue'], 0, ',', '.') }}</div>
            <div class="text-xs text-slate-500 mt-0.5">Omzet hari ini &bull; {{ $kasirSummary['today_transactions'] }} transaksi</div>
        </div>
        <div class="mt-4 grid grid-cols-2 gap-2 pt-3 border-t border-slate-100 text-xs">
            <div>
                <div class="text-slate-400">Capaian Harian</div>
                <div class="font-bold {{ $kasirSummary['today_achievement_pct'] >= 100 ? 'text-emerald-600' : 'text-amber-600' }}">
                    {{ $kasirSummary['today_achievement_pct'] }}%
                </div>
            </div>
            <div>
                <div class="text-slate-400">Omzet Bulan Ini</div>
                <div class="font-bold text-slate-800">Rp {{ number_format($kasirSummary['month_revenue'] / 1000000, 1, ',', '.') }} Jt</div>
            </div>
        </div>
        <a href="{{ route('admin.kasir.index') }}" class="mt-4 inline-flex items-center text-xs font-semibold text-amber-600 hover:text-amber-700">
            Buka Evaluasi Kasir &rarr;
        </a>
    </div>

    <!-- 3. Status Website Perusahaan -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">3. Web donattour.com</span>
            <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $webStatus['is_maintenance'] ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                {{ $webStatus['is_maintenance'] ? 'Maintenance' : 'Online' }}
            </span>
        </div>
        <div class="mt-3">
            <div class="text-2xl font-bold text-slate-900">{{ $webStatus['active_products'] }} Produk Aktif</div>
            <div class="text-xs text-slate-500 mt-0.5">Tersinkron via REST API <code class="text-[11px] bg-slate-100 px-1 rounded">/api/public/*</code></div>
        </div>
        <div class="mt-4 grid grid-cols-3 gap-2 pt-3 border-t border-slate-100 text-xs">
            <div>
                <div class="text-slate-400">Outlet Web</div>
                <div class="font-bold text-slate-800">{{ $webStatus['active_outlets'] }}</div>
            </div>
            <div>
                <div class="text-slate-400">Promo</div>
                <div class="font-bold text-amber-600">{{ $webStatus['active_promos'] }}</div>
            </div>
            <div>
                <div class="text-slate-400">Info</div>
                <div class="font-bold text-slate-800">{{ $webStatus['active_announcements'] }}</div>
            </div>
        </div>
        <a href="{{ route('admin.cms.index') }}" class="mt-4 inline-flex items-center text-xs font-semibold text-amber-600 hover:text-amber-700">
            Kelola Konten Website &rarr;
        </a>
    </div>
</div>

<!-- Charts Row -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <!-- POS Revenue Comparison Chart -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Perbandingan Omzet Harian Antar Outlet (14 Hari)</h2>
                <p class="text-xs text-slate-500">Grafik performa penjualan harian masing-masing outlet POS</p>
            </div>
        </div>
        <div class="h-72">
            <canvas id="outletRevenueChart"></canvas>
        </div>
    </div>

    <!-- Division Attendance Chart -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="mb-4">
            <h2 class="text-sm font-bold text-slate-900">Kehadiran Per Divisi Hari Ini</h2>
            <p class="text-xs text-slate-500">Persentase kehadiran karyawan per divisi</p>
        </div>
        <div class="h-72">
            <canvas id="divisionAttendanceChart"></canvas>
        </div>
    </div>
</div>

<!-- Bottom Grid: Division Table & Recent Office Files -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Ringkasan Kedisiplinan Divisi</h2>
        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2 font-semibold">Divisi</th>
                        <th class="py-2 font-semibold text-center">Hadir</th>
                        <th class="py-2 font-semibold text-center">Telat</th>
                        <th class="py-2 font-semibold text-right">Rate</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($presensiDaily['divisions'] as $div)
                        <tr>
                            <td class="py-2.5 font-medium text-slate-800">{{ $div['name'] }}</td>
                            <td class="py-2.5 text-center">{{ $div['present'] }}/{{ $div['total'] }}</td>
                            <td class="py-2.5 text-center {{ $div['late'] > 0 ? 'text-amber-600 font-semibold' : 'text-slate-400' }}">{{ $div['late'] }}</td>
                            <td class="py-2.5 text-right font-semibold text-emerald-600">{{ $div['attendance_rate'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-slate-400">Data presensi belum tersedia.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <div class="flex items-center justify-between mb-3">
            <h2 class="text-sm font-bold text-slate-900">Aktivitas Dokumen Kantor ({{ $totalFiles }} File)</h2>
            <a href="{{ route('admin.documents.index') }}" class="text-xs font-semibold text-amber-600 hover:text-amber-700">Lihat Semua</a>
        </div>
        <div class="space-y-2.5">
            @forelse($recentLogs as $log)
                <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                    <div class="min-w-0">
                        <span class="font-semibold text-slate-800">{{ $log->admin_name }}</span>
                        <span class="text-slate-500">melakukan</span>
                        <span class="uppercase font-semibold text-amber-700">{{ $log->action }}</span>
                        <div class="text-slate-600 truncate mt-0.5">{{ $log->file_name }}</div>
                    </div>
                    <span class="text-[11px] text-slate-400 shrink-0 ml-2">{{ \App\Support\DateId::tanggalJam($log->created_at) }}</span>
                </div>
            @empty
                <div class="py-6 text-center text-xs text-slate-400">Belum ada aktivitas unggah/unduh dokumen.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const kasirTrend = @json($kasirTrend);
    const divisions = @json($presensiDaily['divisions'] ?? []);
    const palette = ['#f59e0b', '#0f172a', '#10b981', '#3b82f6', '#ec4899'];

    const revCtx = document.getElementById('outletRevenueChart');
    if (revCtx && window.Chart) {
        new Chart(revCtx, {
            type: 'line',
            data: {
                labels: kasirTrend.labels || [],
                datasets: (kasirTrend.outlets || []).map((o, idx) => ({
                    label: o.outlet,
                    data: o.values,
                    borderColor: palette[idx % palette.length],
                    backgroundColor: palette[idx % palette.length] + '22',
                    tension: 0.35,
                    borderWidth: 2,
                    fill: false,
                }))
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } } },
                scales: {
                    y: {
                        ticks: {
                            callback: (val) => 'Rp ' + (val / 1000000).toFixed(1) + 'Jt'
                        }
                    }
                }
            }
        });
    }

    const divCtx = document.getElementById('divisionAttendanceChart');
    if (divCtx && window.Chart) {
        new Chart(divCtx, {
            type: 'bar',
            data: {
                labels: divisions.map(d => d.name),
                datasets: [{
                    label: 'Kehadiran (%)',
                    data: divisions.map(d => d.attendance_rate),
                    backgroundColor: '#f59e0b',
                    borderRadius: 6,
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { min: 0, max: 100 } }
            }
        });
    }
});
</script>
@endpush
