@extends('layouts.app')

@section('title', 'Suntik Presensi')
@section('breadcrumb', 'Kehadiran / Suntik Presensi')
@section('page_title', 'Suntik Presensi Manual')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <h2 class="text-sm font-bold text-zinc-900 mb-1">Input Presensi Manual</h2>
        <p class="text-xs text-zinc-500 mb-4">Simpan ke tabel absensi dan sinkronkan otomatis ke jadwal shift karyawan.</p>

        <form method="POST" action="{{ route('admin.presensi.suntik.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Karyawan</label>
                <select name="user_id" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    <option value="">-- Pilih Karyawan --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->division?->name ?? 'Tanpa Divisi' }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Tanggal</label>
                <input type="date" name="date" value="{{ $selectedDate }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Shift Kerja (Opsional, Auto-isi Jam)</label>
                <select name="shift_id" id="suntik-shift" onchange="applyShiftDefaults()" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    <option value="">-- Tanpa Shift / Manual --</option>
                    @foreach($shifts as $s)
                        <option
                            value="{{ $s->id }}"
                            data-in="{{ $s->checkInTime }}"
                            data-out="{{ $s->checkOutTime }}"
                            data-loc="{{ $s->location?->name ?? '' }}"
                        >
                            {{ $s->name }} ({{ $s->checkInTime }} - {{ $s->checkOutTime }}) {{ $s->location ? '• ' . $s->location->name : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Jenis Suntik</label>
                <select name="mode" id="suntik-mode" onchange="toggleSuntikTimes()" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    <option value="both">IN &amp; OUT (Masuk + Pulang)</option>
                    <option value="in">IN Saja (Masuk)</option>
                    <option value="out">OUT Saja (Pulang)</option>
                </select>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div id="wrap-in-time">
                    <label class="block font-semibold text-zinc-600 mb-1">Jam IN (WIB)</label>
                    <input type="time" step="1" name="in_time" id="suntik-in" value="08:00:00" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div id="wrap-out-time">
                    <label class="block font-semibold text-zinc-600 mb-1">Jam OUT (WIB)</label>
                    <input type="time" step="1" name="out_time" id="suntik-out" value="17:00:00" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-600 mb-1">Catatan Lokasi (Opsional)</label>
                <input type="text" name="location" id="suntik-loc" placeholder="Otomatis dari shift atau isi manual..." class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2.5 rounded-xl bg-zinc-900 text-white font-semibold hover:bg-zinc-800 cursor-pointer">
                Simpan Suntik Presensi
            </button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-sm font-bold text-zinc-900">Riwayat Absensi ({{ \App\Support\DateId::tanggal($selectedDate) }})</h2>
            <form method="GET" action="{{ route('admin.presensi.suntik') }}" class="flex items-center gap-2 text-xs">
                <input type="date" name="date" value="{{ $selectedDate }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1 text-xs">
            </form>
        </div>

        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-zinc-500 border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5">Karyawan</th>
                        <th class="py-2.5">Divisi</th>
                        <th class="py-2.5">Tipe</th>
                        <th class="py-2.5 text-right">Waktu (WIB)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($todayRecords as $rec)
                        <tr>
                            <td class="py-2.5 font-semibold text-zinc-800">{{ $rec->user?->name ?? '-' }}</td>
                            <td class="py-2.5 text-zinc-500">{{ $rec->user?->division?->name ?? '-' }}</td>
                            <td class="py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ strtolower($rec->type) === 'in' ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700' }}">
                                    {{ strtoupper($rec->type) }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right font-medium text-zinc-800">{{ \App\Support\DateId::jam($rec->timestamp) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-zinc-400">Belum ada data absensi pada tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function applyShiftDefaults() {
    const sel = document.getElementById('suntik-shift');
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const inVal = opt.getAttribute('data-in');
    const outVal = opt.getAttribute('data-out');
    if (inVal) document.getElementById('suntik-in').value = inVal.length === 5 ? inVal + ':00' : inVal;
    if (outVal) document.getElementById('suntik-out').value = outVal.length === 5 ? outVal + ':00' : outVal;
}

function toggleSuntikTimes() {
    const mode = document.getElementById('suntik-mode').value;
    document.getElementById('wrap-in-time').classList.toggle('hidden', mode === 'out');
    document.getElementById('wrap-out-time').classList.toggle('hidden', mode === 'in');
}
</script>
@endpush
