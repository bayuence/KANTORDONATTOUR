@extends('layouts.app')

@section('title', 'Lokasi & Cabang Toko — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Lokasi & Cabang Toko')
@section('page_title', 'Lokasi & Cabang Toko')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-3">
        @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')
    </div>

    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs h-fit">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Tambah Cabang Toko</h3>
        <form method="POST" action="{{ route('admin.ayam.lokasi-cabang.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Kode Cabang *</label>
                <input type="text" name="kode" required placeholder="Contoh: LODAN" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Cabang *</label>
                <input type="text" name="nama" required placeholder="Contoh: Ayam Goreng Mitarasa - Lodan" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Alamat</label>
                <textarea name="alamat" rows="2" class="w-full rounded-xl border border-zinc-200 px-3 py-2"></textarea>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Telepon</label>
                <input type="text" name="telepon" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer">
                <input type="checkbox" name="aktif" value="1" checked class="rounded border-zinc-300">
                Cabang Aktif
            </label>
            <button type="submit" class="w-full rounded-xl bg-zinc-900 py-2.5 font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                Simpan Cabang
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 space-y-4">
        @forelse($outlets as $o)
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-3">
                <form method="POST" action="{{ route('admin.ayam.lokasi-cabang.update', $o['id']) }}" class="space-y-3 text-xs">
                    @csrf @method('PUT')
                    <div class="flex items-center justify-between gap-2">
                        <div class="font-bold text-sm text-zinc-900">{{ $o['nama'] }} ({{ $o['kode'] }})</div>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ !empty($o['aktif']) ? 'bg-emerald-50 text-emerald-700' : 'bg-zinc-100 text-zinc-500' }}">
                            {{ !empty($o['aktif']) ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-zinc-600 mb-1">Kode</label>
                            <input type="text" name="kode" value="{{ $o['kode'] }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-1.5">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-zinc-600 mb-1">Nama Cabang</label>
                            <input type="text" name="nama" value="{{ $o['nama'] }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-1.5">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-zinc-600 mb-1">Alamat</label>
                            <input type="text" name="alamat" value="{{ $o['alamat'] ?? '' }}" class="w-full rounded-xl border border-zinc-200 px-3 py-1.5">
                        </div>
                        <div>
                            <label class="block font-semibold text-zinc-600 mb-1">Telepon</label>
                            <input type="text" name="telepon" value="{{ $o['telepon'] ?? '' }}" class="w-full rounded-xl border border-zinc-200 px-3 py-1.5">
                        </div>
                    </div>
                    <div class="flex items-center justify-between pt-2">
                        <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer">
                            <input type="checkbox" name="aktif" value="1" {{ !empty($o['aktif']) ? 'checked' : '' }} class="rounded border-zinc-300">
                            Aktif
                        </label>
                        <div class="flex items-center gap-2">
                            <button type="submit" class="rounded-xl bg-zinc-900 px-3.5 py-1.5 font-semibold text-white hover:bg-zinc-800 cursor-pointer">Simpan</button>
                        </div>
                    </div>
                </form>
                <form method="POST" action="{{ route('admin.ayam.lokasi-cabang.destroy', $o['id']) }}" onsubmit="return confirm('Hapus cabang ini?')" class="text-right">
                    @csrf @method('DELETE')
                    <button type="submit" class="text-[11px] font-semibold text-rose-600 hover:underline cursor-pointer">Hapus Cabang</button>
                </form>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-8 text-center text-xs text-zinc-400">Belum ada data cabang.</div>
        @endforelse
    </div>
</div>
@endsection
