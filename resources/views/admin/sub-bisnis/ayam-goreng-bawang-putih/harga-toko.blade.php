@extends('layouts.app')

@section('title', 'Atur Menu & Harga per Toko — Ayam Goreng Bawang Putih')
@section('breadcrumb', 'Ayam Goreng Bawang Putih / Atur Menu & Harga per Toko')
@section('page_title', 'Atur Menu & Harga per Toko')

@section('content')
<div class="space-y-6">
    @include('admin.sub-bisnis.ayam-goreng-bawang-putih._alerts')

    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-wrap items-center justify-between gap-4">
        <form method="GET" action="{{ route('admin.ayam.harga-toko') }}" class="flex items-center gap-3">
            <label class="text-xs font-semibold text-zinc-700">Pilih Cabang:</label>
            <select name="outlet_id" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs">
                @foreach($outlets as $o)
                    <option value="{{ $o['id'] }}" {{ $selectedOutletId === $o['id'] ? 'selected' : '' }}>{{ $o['nama'] }}</option>
                @endforeach
            </select>
        </form>
    </div>

    @if($selectedOutletId !== '')
        <form method="POST" action="{{ route('admin.ayam.harga-toko.save') }}" class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
            @csrf
            <input type="hidden" name="outlet_id" value="{{ $selectedOutletId }}">

            <div class="flex items-center justify-between pb-3 border-b border-zinc-100">
                <h3 class="text-sm font-bold text-zinc-900">Daftar Harga &amp; Ketersediaan Produk Cabang</h3>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800 cursor-pointer">
                    Simpan Semua Harga Cabang
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-zinc-200 text-[11px] uppercase text-zinc-500">
                            <th class="py-2 pr-3">Menu / Produk</th>
                            <th class="py-2 pr-3">Kategori</th>
                            <th class="py-2 pr-3 text-right">Harga Default</th>
                            <th class="py-2 pr-3">Harga di Cabang Ini (Rp)</th>
                            <th class="py-2 text-center">Tersedia</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($products as $p)
                            @php
                                $ov = $overrides[$p['id']] ?? null;
                                $hargaCabang = $ov ? (int) $ov['harga'] : (int) ($p['harga'] ?? 0);
                                $aktifCabang = $ov ? !empty($ov['aktif']) : !empty($p['aktif']);
                            @endphp
                            <tr>
                                <td class="py-2.5 pr-3 font-semibold text-zinc-900">{{ $p['nama'] }}</td>
                                <td class="py-2.5 pr-3 text-zinc-600">{{ $p['kategori'] ?? '-' }}</td>
                                <td class="py-2.5 pr-3 text-right text-zinc-500">Rp {{ number_format((int) ($p['harga'] ?? 0), 0, ',', '.') }}</td>
                                <td class="py-2.5 pr-3">
                                    <input type="number" name="prices[{{ $p['id'] }}][harga]" value="{{ $hargaCabang }}" min="0" required class="w-36 rounded-xl border border-zinc-200 px-3 py-1.5 text-xs">
                                </td>
                                <td class="py-2.5 text-center">
                                    <input type="checkbox" name="prices[{{ $p['id'] }}][aktif]" value="1" {{ $aktifCabang ? 'checked' : '' }} class="h-4 w-4 rounded border-zinc-300">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </form>
    @endif
</div>
@endsection
