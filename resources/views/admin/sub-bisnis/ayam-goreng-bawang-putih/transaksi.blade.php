@extends('layouts.app')

@section('title', 'Riwayat Transaksi Admin — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Riwayat Transaksi (Admin)')
@section('page_title', 'Riwayat & Audit Transaksi (Admin)')

@section('content')
<div class="space-y-6">
    @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')

    {{-- Filter --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <form method="GET" action="{{ route('admin.ayam.transaksi') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Cabang</label>
                <select name="outlet_id" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs">
                    <option value="">Semua Cabang</option>
                    @foreach($outlets as $o)
                        <option value="{{ $o['id'] }}" {{ $outletId === $o['id'] ? 'selected' : '' }}>{{ $o['nama'] }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Status</label>
                <select name="status" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs">
                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="selesai" {{ $status === 'selesai' ? 'selected' : '' }}>Selesai</option>
                    <option value="batal" {{ $status === 'batal' ? 'selected' : '' }}>Batal</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-zinc-700 mb-1">Metode</label>
                <select name="metode" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs">
                    <option value="all" {{ $metode === 'all' ? 'selected' : '' }}>Semua</option>
                    <option value="tunai" {{ $metode === 'tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="qris" {{ $metode === 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="transfer" {{ $metode === 'transfer' ? 'selected' : '' }}>Transfer</option>
                </select>
            </div>
            <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                Filter Transaksi
            </button>
        </form>
    </div>

    {{-- Daftar Transaksi --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <div class="pb-3 border-b border-zinc-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-zinc-900">Daftar Transaksi ({{ count($transactions) }} nota)</h3>
        </div>

        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-zinc-200 text-[11px] uppercase text-zinc-500">
                        <th class="py-2.5 pr-3">Nota / Waktu</th>
                        <th class="py-2.5 pr-3">Cabang &amp; Kasir</th>
                        <th class="py-2.5 pr-3">Metode</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 pr-3 text-right">Total</th>
                        <th class="py-2.5 pr-3 text-right">Margin / Laba</th>
                        <th class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($transactions as $trx)
                        @php
                            $items = $itemsByOrder[$trx['id']] ?? [];
                            $hppSum = 0;
                            foreach ($items as $it) {
                                $hppSum += ((int) ($it['qty'] ?? 0)) * ((int) ($it['hpp'] ?? 0));
                            }
                            $margin = ((int) ($trx['total'] ?? 0)) - $hppSum;
                        @endphp
                        <tr class="hover:bg-zinc-50/70">
                            <td class="py-3 pr-3 whitespace-nowrap">
                                <div class="font-bold text-zinc-900">#{{ $trx['nomor'] ?? $trx['id'] }}</div>
                                <div class="text-[11px] text-zinc-500">{{ $trx['tanggal'] }} {{ $trx['waktu'] ?? '' }}</div>
                            </td>
                            <td class="py-3 pr-3">
                                <div class="font-semibold text-zinc-800">{{ $trx['outlet_nama'] ?? '-' }}</div>
                                <div class="text-[11px] text-zinc-500">Kasir: {{ $trx['nama_kasir'] ?? '-' }}</div>
                            </td>
                            <td class="py-3 pr-3 uppercase font-semibold">{{ $trx['metode'] ?? '-' }}</td>
                            <td class="py-3 pr-3">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ strtolower((string) ($trx['status'] ?? '')) === 'selesai' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ strtoupper((string) ($trx['status'] ?? '-')) }}
                                </span>
                            </td>
                            <td class="py-3 pr-3 text-right font-bold text-zinc-900">Rp {{ number_format((int) ($trx['total'] ?? 0), 0, ',', '.') }}</td>
                            <td class="py-3 pr-3 text-right font-semibold {{ $margin >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">
                                Rp {{ number_format($margin, 0, ',', '.') }}
                            </td>
                            <td class="py-3 text-right whitespace-nowrap space-x-1">
                                <button type="button" onclick="openTrxModal(@js($trx), @js($items))" class="rounded-lg bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                                    Detail / Edit
                                </button>
                                <form method="POST" action="{{ route('admin.ayam.transaksi.destroy', $trx['id']) }}" class="inline" onsubmit="return confirm('Hapus permanen transaksi ini beserta itemnya?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-zinc-200 px-2.5 py-1 text-[11px] font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-8 text-center text-zinc-400">Tidak ada transaksi pada filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Detail & Edit Transaksi --}}
<div id="trx-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl border border-zinc-200 overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-zinc-100 flex items-center justify-between">
            <h3 id="trx-modal-title" class="text-sm font-bold text-zinc-900">Detail &amp; Edit Transaksi</h3>
            <button type="button" onclick="closeTrxModal()" class="text-zinc-400 hover:text-zinc-700 cursor-pointer">✕</button>
        </div>

        <form id="trx-edit-form" method="POST" action="" class="p-5 overflow-y-auto space-y-4 text-xs">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Status</label>
                    <select id="trx-status" name="status" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="selesai">Selesai</option>
                        <option value="batal">Batal</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Metode Pembayaran</label>
                    <select id="trx-metode" name="metode" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="tunai">Tunai</option>
                        <option value="qris">QRIS</option>
                        <option value="transfer">Transfer Bank</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Catatan</label>
                <input id="trx-catatan" type="text" name="catatan" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>

            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Alasan Batal (jika batal)</label>
                <input id="trx-alasan" type="text" name="alasan_batal" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>

            <div id="trx-items-box" class="space-y-2"></div>

            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Bukti Transfer (Upload gambar baru jika ada)</label>
                <input type="file" accept="image/*" onchange="encodeTrxProof(this)" class="w-full rounded-xl border border-zinc-200 px-3 py-1.5">
                <input id="trx-bukti-input" type="hidden" name="bukti_transfer" value="">
                <div id="trx-bukti-preview" class="mt-2"></div>
            </div>

            <div class="pt-3 border-t border-zinc-100 flex justify-end gap-2">
                <button type="button" onclick="closeTrxModal()" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Tutup</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white hover:bg-zinc-800 cursor-pointer">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openTrxModal(trx, items) {
        document.getElementById('trx-modal-title').textContent = 'Transaksi #' + (trx.nomor || trx.id);
        document.getElementById('trx-edit-form').action = '/kantor/ayam/transaksi/' + encodeURIComponent(trx.id);
        document.getElementById('trx-status').value = (trx.status || 'selesai').toLowerCase();
        document.getElementById('trx-metode').value = (trx.metode || 'tunai').toLowerCase();
        document.getElementById('trx-catatan').value = trx.catatan || '';
        document.getElementById('trx-alasan').value = trx.alasan_batal || '';
        document.getElementById('trx-bukti-input').value = '';

        const proofDiv = document.getElementById('trx-bukti-preview');
        if (trx.bukti_transfer) {
            proofDiv.innerHTML = '<img src="' + trx.bukti_transfer + '" class="max-h-40 rounded-xl border border-zinc-200">';
        } else {
            proofDiv.innerHTML = '<span class="text-zinc-400">Belum ada bukti transfer.</span>';
        }

        const box = document.getElementById('trx-items-box');
        if (items && items.length) {
            let html = '<div class="font-semibold text-zinc-700">Item Pesanan (Edit Qty):</div>';
            items.forEach((it, idx) => {
                html += '<div class="flex items-center justify-between gap-2 rounded-xl bg-zinc-50 border border-zinc-200/70 px-3 py-2">';
                html += '<div class="flex-1"><div class="font-semibold text-zinc-900">' + it.nama_produk + '</div>';
                html += '<div class="text-[11px] text-zinc-500">Harga: Rp ' + Number(it.harga_satuan).toLocaleString('id-ID') + ' • HPP: Rp ' + Number(it.hpp || 0).toLocaleString('id-ID') + '</div></div>';
                html += '<input type="hidden" name="items[' + idx + '][id]" value="' + it.id + '">';
                html += '<input type="hidden" name="items[' + idx + '][harga_satuan]" value="' + it.harga_satuan + '">';
                html += '<input type="number" min="1" name="items[' + idx + '][qty]" value="' + it.qty + '" class="w-20 rounded-lg border border-zinc-300 px-2 py-1 text-center font-semibold">';
                html += '</div>';
            });
            box.innerHTML = html;
        } else {
            box.innerHTML = '';
        }

        const m = document.getElementById('trx-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function closeTrxModal() {
        const m = document.getElementById('trx-modal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }

    function encodeTrxProof(input) {
        const file = input.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => {
            document.getElementById('trx-bukti-input').value = reader.result;
            document.getElementById('trx-bukti-preview').innerHTML = '<img src="' + reader.result + '" class="max-h-40 rounded-xl border border-zinc-200">';
        };
        reader.readAsDataURL(file);
    }
</script>
@endsection
