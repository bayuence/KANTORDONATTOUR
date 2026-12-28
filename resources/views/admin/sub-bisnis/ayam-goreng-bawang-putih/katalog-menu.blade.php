@extends('layouts.app')

@section('title', 'Katalog Menu & Kategori — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Katalog Menu & Kategori')
@section('page_title', 'Katalog Menu & Kategori')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-3">
        @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')
    </div>

    {{-- Form Tambah Produk --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs h-fit">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Tambah Produk Baru</h3>
        <form method="POST" action="{{ route('admin.ayam.katalog-menu.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Produk *</label>
                <input type="text" name="nama" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Paket</label>
                    <input type="text" name="paket" placeholder="Contoh: Paket Reguler" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Varian</label>
                    <input type="text" name="varian" placeholder="Contoh: Original / Pedas" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Kategori *</label>
                <input type="text" name="kategori" required placeholder="Contoh: Ayam, Minuman, Sambal" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Harga Jual (Rp) *</label>
                    <input type="number" name="harga" min="0" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">HPP Modal (Rp) *</label>
                    <input type="number" name="hpp" min="0" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 items-center">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Urutan</label>
                    <input type="number" name="urutan" value="0" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <label class="flex items-center gap-2 pt-5 font-semibold text-zinc-700 cursor-pointer">
                    <input type="checkbox" name="aktif" value="1" checked class="rounded border-zinc-300">
                    Aktif Dijual
                </label>
            </div>
            <button type="submit" class="w-full rounded-xl bg-zinc-900 py-2.5 font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                Tambah Produk
            </button>
        </form>
    </div>

    {{-- Daftar Produk --}}
    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <div class="pb-3 border-b border-zinc-100 flex items-center justify-between">
            <h3 class="text-sm font-bold text-zinc-900">Daftar Menu ({{ count($products) }})</h3>
        </div>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-zinc-200 text-[11px] uppercase text-zinc-500">
                        <th class="py-2 pr-3">Produk</th>
                        <th class="py-2 pr-3">Kategori</th>
                        <th class="py-2 pr-3 text-right">Harga Jual</th>
                        <th class="py-2 pr-3 text-right">HPP</th>
                        <th class="py-2 pr-3 text-center">Status</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($products as $p)
                        <tr>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-zinc-900">{{ $p['nama'] }}</div>
                                <div class="text-[11px] text-zinc-500">{{ trim(($p['paket'] ?? '') . ' ' . ($p['varian'] ?? '')) ?: '-' }}</div>
                            </td>
                            <td class="py-2.5 pr-3 text-zinc-700">{{ $p['kategori'] ?? '-' }}</td>
                            <td class="py-2.5 pr-3 text-right font-semibold">Rp {{ number_format((int) ($p['harga'] ?? 0), 0, ',', '.') }}</td>
                            <td class="py-2.5 pr-3 text-right text-zinc-500">Rp {{ number_format((int) ($p['hpp'] ?? 0), 0, ',', '.') }}</td>
                            <td class="py-2.5 pr-3 text-center">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ !empty($p['aktif']) ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500' }}">
                                    {{ !empty($p['aktif']) ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right whitespace-nowrap space-x-2">
                                <button type="button" onclick="openEditProduk(@js($p))" class="font-semibold text-zinc-800 hover:underline cursor-pointer">Edit</button>
                                <form method="POST" action="{{ route('admin.ayam.katalog-menu.destroy', $p['id']) }}" class="inline" onsubmit="return confirm('Hapus produk ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="font-semibold text-rose-600 hover:underline cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-zinc-400">Belum ada produk.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

{{-- Modal Edit Produk --}}
<div id="edit-produk-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Edit Produk</h3>
        <form id="edit-produk-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Produk *</label>
                <input id="ep-nama" type="text" name="nama" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Paket</label>
                    <input id="ep-paket" type="text" name="paket" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Varian</label>
                    <input id="ep-varian" type="text" name="varian" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Kategori *</label>
                <input id="ep-kategori" type="text" name="kategori" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Harga Jual (Rp) *</label>
                    <input id="ep-harga" type="number" name="harga" min="0" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">HPP (Rp) *</label>
                    <input id="ep-hpp" type="number" name="hpp" min="0" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3 items-center">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Urutan</label>
                    <input id="ep-urutan" type="number" name="urutan" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <label class="flex items-center gap-2 pt-5 font-semibold text-zinc-700 cursor-pointer">
                    <input id="ep-aktif" type="checkbox" name="aktif" value="1" class="rounded border-zinc-300">
                    Aktif Dijual
                </label>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditProduk()" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditProduk(p) {
        document.getElementById('edit-produk-form').action = '/kantor/ayam/katalog-menu/' + encodeURIComponent(p.id);
        document.getElementById('ep-nama').value = p.nama || '';
        document.getElementById('ep-paket').value = p.paket || '';
        document.getElementById('ep-varian').value = p.varian || '';
        document.getElementById('ep-kategori').value = p.kategori || '';
        document.getElementById('ep-harga').value = p.harga || 0;
        document.getElementById('ep-hpp').value = p.hpp || 0;
        document.getElementById('ep-urutan').value = p.urutan || 0;
        document.getElementById('ep-aktif').checked = !!Number(p.aktif);
        const m = document.getElementById('edit-produk-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }
    function closeEditProduk() {
        const m = document.getElementById('edit-produk-modal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endsection
