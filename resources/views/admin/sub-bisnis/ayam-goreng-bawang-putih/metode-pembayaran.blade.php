@extends('layouts.app')

@section('title', 'Atur Metode Pembayaran — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Atur Metode Pembayaran')
@section('page_title', 'Atur Metode Pembayaran (QRIS per Toko)')

@section('content')
<div class="space-y-6">
    @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')

    @forelse($outlets as $o)
        <form method="POST" action="{{ route('admin.ayam.metode-pembayaran.update', $o['id']) }}" class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4 text-xs">
            @csrf @method('PUT')
            <div class="flex items-center justify-between border-b border-zinc-100 pb-3">
                <div>
                    <h3 class="text-sm font-bold text-zinc-900">{{ $o['nama'] }} ({{ $o['kode'] }})</h3>
                    <p class="text-[11px] text-zinc-500">Pengaturan QRIS dinamis &amp; gambar QRIS untuk kasir cabang ini.</p>
                </div>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                    Simpan QRIS
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">QRIS Merchant Name</label>
                    <input type="text" name="qris_merchant_name" value="{{ $o['qris_merchant_name'] ?? '' }}" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">QRIS Merchant City</label>
                    <input type="text" name="qris_merchant_city" value="{{ $o['qris_merchant_city'] ?? '' }}" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>

            <div>
                <label class="block font-semibold text-zinc-700 mb-1">QRIS Payload String</label>
                <textarea name="qris_payload" rows="2" class="w-full rounded-xl border border-zinc-200 px-3 py-2 font-mono text-[11px]">{{ $o['qris_payload'] ?? '' }}</textarea>
            </div>

            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Gambar QRIS (Upload baru atau biarkan kosong untuk mempertahankan)</label>
                <input type="file" accept="image/*" onchange="encodeQrisImg(this, 'qris-img-{{ $o['id'] }}', 'qris-prev-{{ $o['id'] }}')" class="w-full rounded-xl border border-zinc-200 px-3 py-1.5">
                <input id="qris-img-{{ $o['id'] }}" type="hidden" name="qris_image" value="{{ $o['qris_image'] ?? '' }}">
                <div id="qris-prev-{{ $o['id'] }}" class="mt-2">
                    @if(!empty($o['qris_image']))
                        <img src="{{ $o['qris_image'] }}" alt="QRIS" class="h-32 rounded-xl border border-zinc-200">
                    @endif
                </div>
            </div>
        </form>
    @empty
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-8 text-center text-xs text-zinc-400">Belum ada cabang toko.</div>
    @endforelse
</div>

<script>
    function encodeQrisImg(input, hiddenId, prevId) {
        const file = input.files?.[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => {
            document.getElementById(hiddenId).value = reader.result;
            document.getElementById(prevId).innerHTML = '<img src="' + reader.result + '" class="h-32 rounded-xl border border-zinc-200">';
        };
        reader.readAsDataURL(file);
    }
</script>
@endsection
