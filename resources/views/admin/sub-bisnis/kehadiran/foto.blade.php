@extends('layouts.app')

@section('title', 'Foto Presensi & Pembersihan')
@section('breadcrumb', 'Kehadiran / Foto & Pembersihan')
@section('page_title', 'Galeri Foto Presensi & Pembersihan')

@section('content')
<div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-zinc-900">Foto Absensi ({{ \App\Support\DateId::tanggal($selectedDate) }})</h2>
            <p class="text-xs text-zinc-500">Total foto tersimpan di database saat ini: <strong>{{ number_format($totalWithPhoto, 0, ',', '.') }} foto</strong></p>
        </div>

        <form method="GET" action="{{ route('admin.presensi.foto.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
            <select name="user_id" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                <option value="">Semua Karyawan</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ $selectedUserId === $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>
        </form>
    </div>

    <!-- Pembersihan Foto Lama -->
    <div class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200 flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-amber-900">
            <strong>Hemat Ruang Database:</strong> Bersihkan foto base64 lama sebelum tanggal tertentu (riwayat jam masuk/pulang tetap aman).
        </div>
        <form method="POST" action="{{ route('admin.presensi.foto.cleanup') }}" onsubmit="return confirm('Yakin bersihkan semua foto absensi sebelum tanggal yang dipilih?')" class="flex items-center gap-2 text-xs">
            @csrf
            <input type="date" name="before_date" value="{{ now('Asia/Jakarta')->subDays(30)->format('Y-m-d') }}" required class="rounded-xl border border-amber-300 bg-white px-2.5 py-1.5">
            <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">
                Bersihkan Foto Lama
            </button>
        </form>
    </div>

    @if($photos->count() > 0)
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($photos as $item)
                <div class="rounded-2xl border border-zinc-200 overflow-hidden bg-zinc-50">
                    <div class="aspect-square bg-zinc-200 overflow-hidden">
                        <img src="{{ $item->photo }}" alt="{{ $item->user?->name ?? 'Foto' }}" class="w-full h-full object-cover">
                    </div>
                    <div class="p-3 text-xs">
                        <div class="font-semibold text-zinc-900 truncate">{{ $item->user?->name ?? '-' }}</div>
                        <div class="flex items-center justify-between text-[11px] text-zinc-500 mt-1">
                            <span class="px-1.5 py-0.5 rounded {{ strtolower($item->type) === 'in' ? 'bg-emerald-100 text-emerald-700' : 'bg-blue-100 text-blue-700' }} font-semibold">{{ strtoupper($item->type) }}</span>
                            <span>{{ \App\Support\DateId::jam($item->timestamp) }} WIB</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="pt-2">{{ $photos->links() }}</div>
    @else
        <div class="p-8 text-center text-xs text-zinc-400">Tidak ada foto absensi pada tanggal / filter ini.</div>
    @endif
</div>
@endsection
