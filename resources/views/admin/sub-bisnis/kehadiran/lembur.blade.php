@extends('layouts.app')

@section('title', 'Manajemen Lembur')
@section('breadcrumb', 'Kehadiran / Manajemen Lembur')
@section('page_title', 'Manajemen & Persetujuan Lembur')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <h2 class="text-sm font-bold text-zinc-900 mb-3">Tambah / Tugaskan Lembur</h2>
        <form method="POST" action="{{ route('admin.presensi.lembur.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Karyawan</label>
                <select name="user_id" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    <option value="">-- Pilih Karyawan --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->division?->name ?? '-' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Tanggal</label>
                <input type="date" name="date" value="{{ now('Asia/Jakarta')->format('Y-m-d') }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Durasi (Menit)</label>
                    <input type="number" name="duration_minutes" value="60" min="0" max="1440" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="approved">Approved</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Catatan</label>
                <textarea name="note" rows="2" placeholder="Alasan / tugas lembur..." class="w-full rounded-xl border border-zinc-200 px-3 py-2"></textarea>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-zinc-900 text-white font-semibold hover:bg-zinc-800 cursor-pointer">
                Simpan Lembur
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-zinc-900">Daftar Lembur ({{ $overtimes->count() }})</h2>
            <form method="GET" action="{{ route('admin.presensi.lembur') }}" class="flex items-center gap-2 text-xs">
                <input type="month" name="month" value="{{ $monthFilter }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1">
                <select name="status" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1">
                    <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                    <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="approved" {{ $statusFilter === 'approved' ? 'selected' : '' }}>Approved</option>
                    <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Tanggal</th>
                        <th class="py-2.5">Karyawan</th>
                        <th class="py-2.5">Durasi</th>
                        <th class="py-2.5">Catatan</th>
                        <th class="py-2.5">Status</th>
                        <th data-no-sort class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @php $totalLemburSec = 0; @endphp
                    @forelse($overtimes as $ot)
                        @php
                            $otSec = max(0, (int) ($ot->durationMinutes ?? 0) * 60);
                            $totalLemburSec += $otSec;
                            $otH = intdiv($otSec, 3600);
                            $otM = intdiv($otSec % 3600, 60);
                            $otS = $otSec % 60;
                        @endphp
                        <tr>
                            <td class="py-2.5 whitespace-nowrap" data-sort="{{ $ot->date }}">{{ \App\Support\DateId::tanggal($ot->date) }}</td>
                            <td class="py-2.5 font-semibold text-zinc-800">{{ $ot->user?->name ?? '-' }}</td>
                            <td class="py-2.5 whitespace-nowrap">{{ $otH }} jam {{ $otM }} menit {{ $otS }} detik</td>
                            <td class="py-2.5 text-zinc-500">{{ $ot->note ?? '-' }}</td>
                            <td class="py-2.5">
                                <span class="px-2 py-0.5 rounded-full font-semibold text-[11px] {{ strtolower((string) $ot->status) === 'approved' ? 'bg-emerald-50 text-emerald-700' : (strtolower((string) $ot->status) === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $ot->status }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right whitespace-nowrap space-x-1">
                                <form method="POST" action="{{ route('admin.presensi.lembur.update', $ot->id) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('admin.presensi.lembur.update', $ot->id) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-amber-600 text-white font-semibold hover:bg-amber-700 cursor-pointer">Tolak</button>
                                </form>
                                <form method="POST" action="{{ route('admin.presensi.lembur.destroy', $ot->id) }}" class="inline" onsubmit="return confirm('Hapus data lembur ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-semibold ml-1 cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-zinc-400">Belum ada data lembur.</td></tr>
                    @endforelse
                </tbody>
                @if($overtimes->isNotEmpty())
                    @php
                        $totH = intdiv($totalLemburSec, 3600);
                        $totM = intdiv($totalLemburSec % 3600, 60);
                        $totS = $totalLemburSec % 60;
                    @endphp
                    <tfoot>
                        <tr class="border-t-2 border-zinc-200 bg-zinc-50 font-bold text-zinc-900">
                            <td colspan="2" class="py-2.5 px-2 text-right">Total Durasi Lembur</td>
                            <td colspan="4" class="py-2.5 whitespace-nowrap">{{ $totH }} jam {{ $totM }} menit {{ $totS }} detik</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
