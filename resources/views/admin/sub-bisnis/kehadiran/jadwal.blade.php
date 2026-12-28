@extends('layouts.app')

@section('title', 'Manajemen Jadwal & Tukar Shift')
@section('breadcrumb', 'Kehadiran / Jadwal & Tukar Shift')
@section('page_title', 'Manajemen Jadwal & Tukar Shift')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <h2 class="text-sm font-bold text-zinc-900 mb-3">Atur Jadwal Massal / Harian</h2>
        <form method="POST" action="{{ route('admin.presensi.jadwal.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Pilih Karyawan (Bisa Banyak)</label>
                <select name="user_ids[]" multiple required size="6" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->division?->name ?? 'Tanpa Divisi' }})</option>
                    @endforeach
                </select>
                <span class="text-[10px] text-zinc-400">Tahan Ctrl / klik untuk memilih lebih dari satu karyawan.</span>
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Shift</label>
                <select name="shift_id" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    @foreach($shifts as $s)
                        <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->checkInTime }} - {{ $s->checkOutTime }})</option>
                    @endforeach
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="start_date" value="{{ now('Asia/Jakarta')->format('Y-m-d') }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="end_date" value="{{ now('Asia/Jakarta')->format('Y-m-d') }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-zinc-900 text-white font-semibold hover:bg-zinc-800 cursor-pointer">
                Simpan Jadwal Shift
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-zinc-900">Pengajuan Tukar Shift ({{ $changeRequests->count() }})</h2>
        </div>
        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Tanggal</th>
                        <th class="py-2.5">Karyawan</th>
                        <th class="py-2.5">Shift Baru</th>
                        <th class="py-2.5">Alasan</th>
                        <th class="py-2.5">Status</th>
                        <th data-no-sort class="py-2.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($changeRequests as $cr)
                        <tr>
                            <td class="py-2.5 whitespace-nowrap">{{ \App\Support\DateId::tanggal($cr->requestDate) }}</td>
                            <td class="py-2.5 font-semibold text-zinc-800">{{ $cr->user?->name ?? '-' }}</td>
                            <td class="py-2.5 text-zinc-600">{{ $cr->newShift?->name ?? '-' }}</td>
                            <td class="py-2.5 text-zinc-500">{{ $cr->reason ?? '-' }}</td>
                            <td class="py-2.5"><span class="px-2 py-0.5 rounded-full bg-zinc-100 text-zinc-700 font-medium">{{ $cr->status }}</span></td>
                            <td class="py-2.5 text-right whitespace-nowrap space-x-1">
                                <form method="POST" action="{{ route('admin.presensi.jadwal.tukar.update', $cr->id) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="approved">
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">Setujui</button>
                                </form>
                                <form method="POST" action="{{ route('admin.presensi.jadwal.tukar.update', $cr->id) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="status" value="rejected">
                                    <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 text-white font-semibold hover:bg-rose-700 cursor-pointer">Tolak</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-zinc-400">Tidak ada pengajuan tukar shift.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-zinc-900">Daftar Jadwal ({{ \App\Support\DateId::bulan($selectedMonth) }})</h2>
        <form method="GET" action="{{ route('admin.presensi.jadwal') }}">
            <input type="month" name="month" value="{{ $selectedMonth }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
        </form>
    </div>
    <div class="overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr>
                    <th class="py-2.5">Tanggal</th>
                    <th class="py-2.5">Karyawan</th>
                    <th class="py-2.5">Divisi</th>
                    <th class="py-2.5">Shift</th>
                    <th data-no-sort class="py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse($schedules as $sch)
                    <tr>
                        <td class="py-2.5 whitespace-nowrap">{{ \App\Support\DateId::tanggal($sch->date) }}</td>
                        <td class="py-2.5 font-semibold text-zinc-800">{{ $sch->user?->name ?? '-' }}</td>
                        <td class="py-2.5 text-zinc-500">{{ $sch->user?->division?->name ?? '-' }}</td>
                        <td class="py-2.5 text-zinc-700">{{ $sch->shift?->name ?? '-' }} ({{ $sch->shift?->checkInTime }} - {{ $sch->shift?->checkOutTime }})</td>
                        <td class="py-2.5 text-right">
                            <form method="POST" action="{{ route('admin.presensi.jadwal.destroy', $sch->id) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-zinc-400">Belum ada jadwal pada bulan ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
