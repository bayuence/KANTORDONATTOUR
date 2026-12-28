@extends('layouts.app')

@section('title', 'Format Struk — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Format Struk')
@section('page_title', 'Format Catatan Struk per Toko')

@section('content')
<div class="space-y-6">
    @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')

    @forelse($outlets as $o)
        <form method="POST" action="{{ route('admin.ayam.format-struk.update', $o['id']) }}" class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-3 text-xs">
            @csrf @method('PUT')
            <div class="flex items-center justify-between border-b border-zinc-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-zinc-900">{{ $o['nama'] }} ({{ $o['kode'] }})</h3>
                    <p class="text-[11px] text-zinc-500">Teks footer / catatan struk yang dicetak di bagian bawah nota kasir.</p>
                </div>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                    Simpan Struk
                </button>
            </div>

            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Catatan Struk</label>
                <textarea name="catatan_struk" rows="3" placeholder="Contoh: Terima kasih telah berkunjung ke Ayam Goreng Mitarasa!" class="w-full rounded-xl border border-zinc-200 px-3 py-2">{{ $o['catatan_struk'] ?? '' }}</textarea>
            </div>
        </form>
    @empty
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-8 text-center text-xs text-zinc-400">Belum ada cabang toko.</div>
    @endforelse
</div>
@endsection
