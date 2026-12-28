@extends('layouts.app')

@section('title', 'Laporan Harian & Keterlambatan')
@section('breadcrumb', 'Kehadiran / Laporan Harian')
@section('page_title', 'Laporan Harian & Keterlambatan')

@section('content')
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Hadir</div>
        <div class="text-2xl font-bold text-zinc-900 mt-1">{{ $daily['summary']['totalPresent'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Tepat Waktu</div>
        <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $daily['summary']['totalOnTime'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Terlambat</div>
        <div class="text-2xl font-bold text-amber-600 mt-1">{{ $daily['summary']['totalLate'] ?? 0 }}</div>
    </div>
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
        <div class="text-xs text-zinc-500">Belum / Tidak Hadir</div>
        <div class="text-2xl font-bold text-rose-600 mt-1">{{ $daily['summary']['totalAbsent'] ?? 0 }}</div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-bold text-zinc-900">Detail Kehadiran ({{ \App\Support\DateId::tanggal($selectedDate) }})</h2>
        <form method="GET" action="{{ route('admin.presensi.laporan-harian') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
            <select name="division" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                <option value="">Semua Divisi</option>
                @foreach($divisions as $div)
                    <option value="{{ $div }}" {{ $divisionFilter === $div ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="present" {{ $statusFilter === 'present' ? 'selected' : '' }}>Hadir</option>
                <option value="ontime" {{ $statusFilter === 'ontime' ? 'selected' : '' }}>Tepat Waktu</option>
                <option value="late" {{ $statusFilter === 'late' ? 'selected' : '' }}>Terlambat</option>
                <option value="absent" {{ $statusFilter === 'absent' ? 'selected' : '' }}>Belum / Tidak Hadir</option>
            </select>
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama..." class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
            <button type="submit" class="px-3 py-1.5 rounded-xl bg-zinc-900 text-white font-semibold">Filter</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr>
                    <th class="py-2.5">Karyawan</th>
                    <th class="py-2.5">Divisi</th>
                    <th class="py-2.5">Shift</th>
                    <th class="py-2.5">Masuk (WIB)</th>
                    <th class="py-2.5">Pulang (WIB)</th>
                    <th class="py-2.5 text-right">Status &amp; Telat</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse($items as $row)
                    @php
                        $lateSec = (int) ($row['lateSeconds'] ?? 0);
                        $lateMin = intdiv($lateSec, 60);
                        $lateRem = $lateSec % 60;
                    @endphp
                    <tr>
                        <td class="py-2.5 font-semibold text-zinc-800">{{ $row['user']['name'] ?? '-' }}</td>
                        <td class="py-2.5 text-zinc-500">{{ $row['user']['division']['name'] ?? '-' }}</td>
                        <td class="py-2.5 text-zinc-500">{{ $row['shift']['name'] ?? '-' }}</td>
                        <td class="py-2.5">{{ \App\Support\DateId::jam($row['inRecord']['timestamp'] ?? null) }}</td>
                        <td class="py-2.5">{{ \App\Support\DateId::jam($row['outRecord']['timestamp'] ?? null) }}</td>
                        <td class="py-2.5 text-right">
                            @if(!empty($row['inRecord']))
                                @if(!empty($row['isLate']))
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">Terlambat ({{ $lateMin }}m {{ $lateRem }}d)</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold">Tepat Waktu</span>
                                @endif
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-medium">Belum / Tidak Hadir</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-zinc-400">Tidak ada data yang cocok dengan filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
