@extends('layouts.app')

@section('title', 'Konten & Pengaturan FYP')
@section('breadcrumb', 'Kehadiran / Konten & FYP')
@section('page_title', 'Konten Karyawan & Pengaturan FYP')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <!-- Pengaturan Tarif Konten & FYP -->
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <h2 class="text-sm font-bold text-zinc-900">Pengaturan Tarif &amp; FYP</h2>
        <form method="POST" action="{{ route('admin.presensi.konten.settings') }}" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Fee Video (Rp)</label>
                    <input type="number" name="fee_video" value="{{ $settings?->feeVideo ?? 15000 }}" min="0" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Fee Foto (Rp)</label>
                    <input type="number" name="fee_foto" value="{{ $settings?->feeFoto ?? 5000 }}" min="0" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Bonus FYP Flat 1x (Rp)</label>
                    <input type="number" name="fyp_rate" value="{{ $settings?->fypRatePerView ?? 50000 }}" min="0" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Minimal Views FYP</label>
                    <input type="number" name="fyp_min_views" value="{{ $settings?->fypMinViews ?? 10000 }}" min="1" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <button type="submit" class="w-full py-2 rounded-xl bg-zinc-900 text-white font-semibold hover:bg-zinc-800 cursor-pointer">
                Simpan Pengaturan Tarif
            </button>
        </form>

        <hr class="border-zinc-100">

        <h2 class="text-sm font-bold text-zinc-900">Tambah Konten Manual</h2>
        <form method="POST" action="{{ route('admin.presensi.konten.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Karyawan</label>
                <select name="user_id" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Tanggal</label>
                    <input type="date" name="tanggal" value="{{ now('Asia/Jakarta')->format('Y-m-d') }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Jenis</label>
                    <select name="jenis" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="VIDEO">VIDEO</option>
                        <option value="FOTO">FOTO</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Platform</label>
                    <input type="text" name="platform" value="TikTok" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Views</label>
                    <input type="number" name="views" value="0" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Link Konten</label>
                <input type="url" name="link" placeholder="https://..." class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <label class="flex items-center gap-2">
                <input type="checkbox" name="is_fyp" value="1" class="rounded border-zinc-300">
                <span class="font-semibold text-zinc-700">Klaim Bonus FYP (Flat 1x)</span>
            </label>
            <button type="submit" class="w-full py-2 rounded-xl bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">
                Tambah Konten
            </button>
        </form>
    </div>

    <!-- Rekap & Daftar Konten -->
    <div class="lg:col-span-2 space-y-5">
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-sm font-bold text-zinc-900">Rekap Konten ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
                <form method="GET" action="{{ route('admin.presensi.konten') }}">
                    <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
                </form>
            </div>
            <div class="overflow-x-auto">
                <table data-sortable class="w-full text-left text-xs">
                    <thead class="text-zinc-500 border-b border-zinc-200">
                        <tr>
                            <th class="py-2">Karyawan</th>
                            <th class="py-2 text-center">Konten</th>
                            <th class="py-2 text-center">FYP</th>
                            <th class="py-2 text-right">Views</th>
                            <th class="py-2 text-right">Total Fee</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse($rekapUsers as $r)
                            <tr>
                                <td class="py-2 font-semibold text-zinc-800">{{ $r['nama'] ?? '-' }}</td>
                                <td class="py-2 text-center">{{ $r['totalKonten'] ?? 0 }}</td>
                                <td class="py-2 text-center text-emerald-600 font-semibold">{{ $r['totalFyp'] ?? 0 }}</td>
                                <td class="py-2 text-right">{{ number_format($r['totalViews'] ?? 0, 0, ',', '.') }}</td>
                                <td class="py-2 text-right font-semibold">Rp {{ number_format($r['totalFee'] ?? 0, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-4 text-center text-zinc-400">Belum ada rekap konten bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-3">
            <h2 class="text-sm font-bold text-zinc-900">Verifikasi Detail Konten ({{ $records->count() }})</h2>
            <div class="overflow-x-auto">
                <table data-sortable class="w-full text-left text-xs">
                    <thead class="text-zinc-500 border-b border-zinc-200">
                        <tr>
                            <th class="py-2">Tanggal</th>
                            <th class="py-2">Karyawan</th>
                            <th class="py-2">Platform / Jenis</th>
                            <th class="py-2 text-right">Views</th>
                            <th class="py-2 text-right">Total Fee</th>
                            <th data-no-sort class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse($records as $rec)
                            <tr>
                                <td class="py-2 whitespace-nowrap">{{ \App\Support\DateId::tanggal($rec->tanggal) }}</td>
                                <td class="py-2 font-semibold text-zinc-800">{{ $rec->user?->name ?? '-' }}</td>
                                <td class="py-2">
                                    {{ $rec->platform }} ({{ $rec->jenis }})
                                    @if(!empty($rec->link))
                                        <a href="{{ $rec->link }}" target="_blank" rel="noopener noreferrer" class="text-blue-600 hover:underline ml-1">Link</a>
                                    @endif
                                </td>
                                <td class="py-2 text-right">{{ number_format($rec->views ?? 0, 0, ',', '.') }}</td>
                                <td class="py-2 text-right font-semibold">Rp {{ number_format($rec->totalFee ?? 0, 0, ',', '.') }}</td>
                                <td class="py-2 text-right whitespace-nowrap space-x-1">
                                    <form method="POST" action="{{ route('admin.presensi.konten.fyp', $rec->id) }}" class="inline">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="is_fyp" value="{{ $rec->isFyp ? '0' : '1' }}">
                                        <button type="submit" class="px-2 py-1 rounded-lg text-[11px] font-semibold cursor-pointer {{ $rec->isFyp ? 'bg-emerald-600 text-white' : 'bg-zinc-100 text-zinc-700' }}">
                                            {{ $rec->isFyp ? 'FYP ✓' : 'Set FYP' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.presensi.konten.destroy', $rec->id) }}" class="inline" onsubmit="return confirm('Hapus konten ini?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline font-semibold ml-1 cursor-pointer">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-5 text-center text-zinc-400">Belum ada record konten.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
