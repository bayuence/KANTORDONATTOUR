@extends('layouts.app')

@section('title', 'Laporan Admin — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Laporan (Admin)')
@section('page_title', 'Laporan Keuangan & Operasional (Admin)')

@section('content')
<style>
    @media print {
        @page { size: A4 portrait; margin: 12mm; }
        .print-clean { border: none !important; box-shadow: none !important; padding: 0 !important; }
    }
</style>
<div class="space-y-6">
    @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')

    {{-- Filter & Cetak A4 --}}
    <div class="no-print bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <form method="GET" action="{{ route('admin.ayam.laporan') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Cabang / Toko</label>
                <select name="outlet_id" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900">
                    <option value="">Semua Cabang</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o['id'] }}" {{ $outletId === $o['id'] ? 'selected' : '' }}>{{ $o['nama'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                Terapkan Filter
            </button>
        </form>

        <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl border border-zinc-300 bg-zinc-50 px-4 py-2 text-xs font-semibold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
            Cetak PDF A4
        </button>
    </div>

    {{-- Header Cetak --}}
    <div class="hidden print:block border-b border-zinc-300 pb-3">
        <h2 class="text-base font-bold text-zinc-900">Laporan Admin — Ayam Goreng Bawang Putih (Mitarasa)</h2>
        <p class="text-xs text-zinc-600">Periode: {{ $startDate }} s/d {{ $endDate }} • Total Transaksi Selesai: {{ $summary['jumlah_transaksi'] }}</p>
    </div>

    {{-- Ringkasan Omzet & Keuntungan Bersih --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">Total Omzet ({{ $summary['jumlah_transaksi'] }} nota)</div>
            <div class="text-lg font-bold text-zinc-900 mt-1">Rp {{ number_format($summary['omzet'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">Tunai</div>
            <div class="text-lg font-bold text-emerald-700 mt-1">Rp {{ number_format($summary['tunai'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">QRIS</div>
            <div class="text-lg font-bold text-sky-700 mt-1">Rp {{ number_format($summary['qris'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">Transfer Bank</div>
            <div class="text-lg font-bold text-indigo-700 mt-1">Rp {{ number_format($summary['transfer'], 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">Total HPP</div>
            <div class="text-base font-bold text-zinc-800 mt-1">Rp {{ number_format($summary['total_hpp'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">Pengeluaran Toko</div>
            <div class="text-base font-bold text-amber-700 mt-1">Rp {{ number_format($summary['pengeluaran_toko'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">Kerugian Produk Sisa</div>
            <div class="text-base font-bold text-rose-700 mt-1">Rp {{ number_format($summary['kerugian_produk_sisa'], 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-[11px] font-medium text-zinc-500">Keuntungan Bersih</div>
            <div class="text-base font-bold {{ $summary['keuntungan_bersih'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-1">
                Rp {{ number_format($summary['keuntungan_bersih'], 0, ',', '.') }}
            </div>
        </div>
        <div class="bg-zinc-900 rounded-2xl p-4 shadow-xs text-white">
            <div class="text-[11px] font-medium text-zinc-300">Rekap Uang Fisik Laci</div>
            <div class="text-base font-bold mt-1">Rp {{ number_format($summary['uang_fisik_laci'], 0, ',', '.') }}</div>
            <div class="text-[10px] text-zinc-400 mt-0.5">Kas Awal + Tunai - Pengeluaran Tunai</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Performa Cabang --}}
        <div class="print-clean bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <h3 class="text-sm font-bold text-zinc-900 pb-3 border-b border-zinc-100">Performa Cabang</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-zinc-200 text-[11px] uppercase text-zinc-500">
                            <th class="py-2 pr-3">Cabang</th>
                            <th class="py-2 pr-3 text-right">Nota</th>
                            <th class="py-2 pr-3 text-right">Tunai</th>
                            <th class="py-2 pr-3 text-right">QRIS</th>
                            <th class="py-2 pr-3 text-right">Transfer</th>
                            <th class="py-2 text-right">Omzet</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse($summary['performa_cabang'] as $c)
                            <tr>
                                <td class="py-2.5 pr-3 font-semibold text-zinc-900">{{ $c['cabang_nama'] }}</td>
                                <td class="py-2.5 pr-3 text-right">{{ $c['transaksi'] }}</td>
                                <td class="py-2.5 pr-3 text-right">Rp {{ number_format((int) $c['tunai'], 0, ',', '.') }}</td>
                                <td class="py-2.5 pr-3 text-right">Rp {{ number_format((int) $c['qris'], 0, ',', '.') }}</td>
                                <td class="py-2.5 pr-3 text-right">Rp {{ number_format((int) $c['transfer'], 0, ',', '.') }}</td>
                                <td class="py-2.5 text-right font-bold text-zinc-900">Rp {{ number_format((int) $c['omzet'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-zinc-400">Belum ada transaksi selesai pada periode ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Menu Terlaris --}}
        <div class="print-clean bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <h3 class="text-sm font-bold text-zinc-900 pb-3 border-b border-zinc-100">10 Menu Terlaris</h3>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-zinc-200 text-[11px] uppercase text-zinc-500">
                            <th class="py-2 pr-3">No</th>
                            <th class="py-2 pr-3">Produk</th>
                            <th class="py-2 pr-3 text-right">Qty</th>
                            <th class="py-2 text-right">Total Penjualan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse($summary['top_menus'] as $idx => $m)
                            <tr>
                                <td class="py-2.5 pr-3 text-zinc-400">{{ $idx + 1 }}</td>
                                <td class="py-2.5 pr-3 font-semibold text-zinc-900">{{ $m['nama_produk'] }}</td>
                                <td class="py-2.5 pr-3 text-right font-semibold text-emerald-700">{{ $m['total_qty'] }}</td>
                                <td class="py-2.5 text-right font-semibold">Rp {{ number_format((int) $m['total_omzet'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-zinc-400">Belum ada data penjualan menu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Detail Uang Awal Toko --}}
    <div class="print-clean bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <h3 class="text-sm font-bold text-zinc-900 pb-3 border-b border-zinc-100">Detail Uang Awal Toko (Modal Laci)</h3>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-zinc-200 text-[11px] uppercase text-zinc-500">
                        <th class="py-2 pr-3">Tanggal</th>
                        <th class="py-2 pr-3">Cabang</th>
                        <th class="py-2 pr-3">Kasir</th>
                        <th class="py-2 pr-3">Buka / Tutup</th>
                        <th class="py-2 pr-3">Sumber Dana</th>
                        <th class="py-2 pr-3 text-right">Kas Awal</th>
                        <th class="py-2">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($summary['uang_awal_list'] as $ua)
                        <tr>
                            <td class="py-2.5 pr-3 whitespace-nowrap">{{ $ua['tanggal'] ?? '-' }}</td>
                            <td class="py-2.5 pr-3 font-semibold">{{ $ua['outlet_nama'] ?? '-' }}</td>
                            <td class="py-2.5 pr-3">{{ $ua['kasir_nama'] ?? '-' }}</td>
                            <td class="py-2.5 pr-3 whitespace-nowrap text-zinc-500">{{ $ua['buka_pada'] ?? '-' }} / {{ $ua['tutup_pada'] ?? 'Aktif' }}</td>
                            <td class="py-2.5 pr-3">{{ $ua['sumber_dana'] ?? '-' }}</td>
                            <td class="py-2.5 pr-3 text-right font-semibold">Rp {{ number_format((int) ($ua['kas_awal'] ?? 0), 0, ',', '.') }}</td>
                            <td class="py-2.5 text-zinc-500">{{ $ua['catatan'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-zinc-400">Belum ada catatan uang awal pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
