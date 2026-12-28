@extends('layouts.app')

@section('title', 'Monitoring Kasir (POS)')
@section('breadcrumb', 'Monitoring Kasir')
@section('page_title', 'Evaluasi & Monitoring Aplikasi Kasir (POS)')

@section('content')
<div class="flex flex-wrap items-center justify-between gap-3">
    <form method="GET" action="{{ route('admin.kasir.index') }}" class="flex items-center gap-2">
        <input type="month" name="month" value="{{ $selectedMonth }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs bg-white">
        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white text-xs font-semibold hover:bg-slate-800">Filter Bulan</button>
    </form>

    <form method="POST" action="{{ route('admin.kasir.sync') }}">
        @csrf
        <button type="submit" class="px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-bold shadow-sm transition">
            Sinkronisasi API Kasir
        </button>
    </form>
</div>

<!-- Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Omzet Hari Ini</div>
        <div class="text-xl font-bold text-slate-900 mt-1">Rp {{ number_format($summary['today_revenue'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-slate-400 mt-1">Target: Rp {{ number_format($summary['today_target'], 0, ',', '.') }} ({{ $summary['today_achievement_pct'] }}%)</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Transaksi Hari Ini</div>
        <div class="text-xl font-bold text-slate-900 mt-1">{{ number_format($summary['today_transactions']) }} Struk</div>
        <div class="text-[11px] text-slate-400 mt-1">Avg Basket: Rp {{ number_format($summary['avg_basket'], 0, ',', '.') }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Omzet Bulan Ini</div>
        <div class="text-xl font-bold text-emerald-600 mt-1">Rp {{ number_format($summary['month_revenue'], 0, ',', '.') }}</div>
        <div class="text-[11px] text-slate-400 mt-1">Capaian Target: {{ $summary['month_achievement_pct'] }}%</div>
    </div>
    <div class="bg-white rounded-2xl border border-slate-200 p-4">
        <div class="text-xs text-slate-500">Status Koneksi POS</div>
        <div class="text-sm font-bold mt-2 {{ $summary['external_connected'] ? 'text-emerald-600' : 'text-amber-600' }}">
            {{ $summary['external_connected'] ? 'Terhubung ke API POS' : 'Mode Database Lokal MySQL' }}
        </div>
    </div>
</div>

<!-- Outlet Evaluation & Input Manual -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Evaluasi Target Outlet ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2">Outlet</th>
                        <th class="py-2 text-right">Omzet</th>
                        <th class="py-2 text-right">Target Bulanan</th>
                        <th class="py-2 text-center">Transaksi</th>
                        <th class="py-2 text-right">Capaian</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($outletEvaluation as $row)
                        <tr>
                            <td class="py-2.5">
                                <div class="font-semibold text-slate-800">{{ $row['outlet']->name }}</div>
                                <div class="text-[11px] text-slate-400">{{ $row['outlet']->code }} &bull; {{ $row['outlet']->city }}</div>
                            </td>
                            <td class="py-2.5 text-right font-semibold">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right text-slate-500">Rp {{ number_format($row['outlet']->monthly_target, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-center">{{ number_format($row['transactions']) }}</td>
                            <td class="py-2.5 text-right font-bold {{ $row['achievement_pct'] >= 80 ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ $row['achievement_pct'] }}%
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Input Penjualan Harian -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Input / Koreksi Omzet Harian</h2>
        <form method="POST" action="{{ route('admin.kasir.sales.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Outlet</label>
                <select name="pos_outlet_id" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    @foreach($outlets as $o)
                        <option value="{{ $o->id }}">{{ $o->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tanggal</label>
                <input type="date" name="sale_date" value="{{ now()->format('Y-m-d') }}" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Omzet Bersih (Rp)</label>
                    <input type="number" name="net_revenue" required min="0" step="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-slate-600 mb-1">Jml Transaksi</label>
                    <input type="number" name="transaction_count" required min="0" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                </div>
            </div>
            <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold">Simpan Data Penjualan</button>
        </form>
    </div>
</div>

<!-- Top Products -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Produk Terlaris ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
    <div class="overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2">Nama Produk</th>
                    <th class="py-2">Kategori</th>
                    <th class="py-2 text-right">Qty Terjual</th>
                    <th class="py-2 text-right">Total Omzet</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($topProducts as $prod)
                    <tr>
                        <td class="py-2.5 font-semibold text-slate-800">{{ $prod->product_name }}</td>
                        <td class="py-2.5 text-slate-500">{{ $prod->category ?? '-' }}</td>
                        <td class="py-2.5 text-right font-semibold">{{ number_format($prod->qty_sold) }}</td>
                        <td class="py-2.5 text-right font-bold text-emerald-600">Rp {{ number_format($prod->revenue, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="py-6 text-center text-slate-400">Belum ada data produk terlaris.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
