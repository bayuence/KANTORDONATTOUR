@extends('layouts.app')

@section('title', 'Pengeluaran Admin — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Pengeluaran (Admin)')
@section('page_title', 'Pengeluaran & Kerugian Produk (Admin)')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-3">
        @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')
    </div>

    {{-- Form Tambah Pengeluaran --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs h-fit">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Tambah Catatan Pengeluaran</h3>
        <form method="POST" action="{{ route('admin.ayam.pengeluaran.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Cabang / Toko *</label>
                <select name="outlet_id" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    @foreach($outlets as $o)
                        <option value="{{ $o['id'] }}">{{ $o['nama'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Tanggal *</label>
                    <input type="date" name="tanggal" value="{{ now('Asia/Jakarta')->format('Y-m-d') }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Metode *</label>
                    <select name="metode" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Kategori *</label>
                <select name="kategori" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    <option value="Operasional Toko">Operasional Toko</option>
                    <option value="Bahan Baku">Bahan Baku</option>
                    <option value="Gas & Listrik">Gas &amp; Listrik</option>
                    <option value="Kerugian Produk Sisa">Kerugian Produk Sisa</option>
                    <option value="Lainnya">Lainnya</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Petugas *</label>
                <input type="text" name="kasir_nama" value="{{ auth()->user()?->name }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nominal (Rp) *</label>
                <input type="number" name="nominal" min="1" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Keterangan *</label>
                <textarea name="keterangan" rows="2" required class="w-full rounded-xl border border-zinc-200 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full rounded-xl bg-zinc-900 py-2.5 font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                Simpan Pengeluaran
            </button>
        </form>
    </div>

    {{-- Daftar Pengeluaran --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <form method="GET" action="{{ route('admin.ayam.pengeluaran') }}" class="flex flex-wrap items-end gap-3 pb-3 border-b border-zinc-100">
            <div>
                <label class="block text-[11px] font-semibold text-zinc-600 mb-1">Dari</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-zinc-200 px-2.5 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-zinc-600 mb-1">Sampai</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-zinc-200 px-2.5 py-1.5 text-xs">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-zinc-600 mb-1">Cabang</label>
                <select name="outlet_id" class="rounded-xl border border-zinc-200 px-2.5 py-1.5 text-xs">
                    <option value="">Semua Cabang</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o['id'] }}" {{ $outletId === $o['id'] ? 'selected' : '' }}>{{ $o['nama'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-zinc-900 px-3.5 py-1.5 text-xs font-semibold text-white cursor-pointer">Filter</button>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-zinc-200 text-[11px] uppercase text-zinc-500">
                        <th class="py-2 pr-3">Tanggal</th>
                        <th class="py-2 pr-3">Cabang &amp; Petugas</th>
                        <th class="py-2 pr-3">Kategori &amp; Keterangan</th>
                        <th class="py-2 pr-3 text-right">Nominal</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @php $totalExp = 0; @endphp
                    @forelse($expenses as $exp)
                        @php $totalExp += (int) ($exp['nominal'] ?? 0); @endphp
                        <tr>
                            <td class="py-2.5 pr-3 whitespace-nowrap">{{ $exp['tanggal'] }}</td>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-zinc-900">{{ $exp['outlet_nama'] ?? '-' }}</div>
                                <div class="text-[11px] text-zinc-500">{{ $exp['kasir_nama'] ?? '-' }} ({{ strtoupper((string) ($exp['metode'] ?? 'tunai')) }})</div>
                            </td>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-zinc-800">{{ $exp['kategori'] ?? '-' }}</div>
                                <div class="text-[11px] text-zinc-500">{{ $exp['keterangan'] ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 pr-3 text-right font-bold text-rose-700 whitespace-nowrap">Rp {{ number_format((int) ($exp['nominal'] ?? 0), 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.ayam.pengeluaran.destroy', $exp['id']) }}" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-zinc-400">Belum ada catatan pengeluaran pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if(!empty($expenses))
                    <tfoot>
                        <tr class="border-t-2 border-zinc-200 bg-zinc-50 font-bold text-zinc-900">
                            <td colspan="3" class="py-2.5 pr-3 text-right">Total Pengeluaran</td>
                            <td class="py-2.5 pr-3 text-right">Rp {{ number_format($totalExp, 0, ',', '.') }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
