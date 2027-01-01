@extends('layouts.app')

@section('title', 'Master Data Kehadiran')
@section('breadcrumb', 'Kehadiran / Master Data')
@section('page_title', 'Master Data (Karyawan, Divisi, Lokasi & Shift)')

@section('content')
<div class="flex flex-wrap items-center gap-1.5 bg-zinc-200/60 p-1.5 rounded-2xl w-fit">
    <button type="button" onclick="switchMasterTab('karyawan')" data-master-tab="karyawan" class="master-tab px-4 py-2 rounded-xl text-xs font-semibold bg-white text-zinc-900 shadow-xs cursor-pointer">Karyawan ({{ $users->count() }})</button>
    <button type="button" onclick="switchMasterTab('divisi')" data-master-tab="divisi" class="master-tab px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 cursor-pointer">Divisi ({{ $divisions->count() }})</button>
    <button type="button" onclick="switchMasterTab('lokasi')" data-master-tab="lokasi" class="master-tab px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 cursor-pointer">Lokasi ({{ $locations->count() }})</button>
    <button type="button" onclick="switchMasterTab('shift')" data-master-tab="shift" class="master-tab px-4 py-2 rounded-xl text-xs font-semibold text-zinc-600 cursor-pointer">Shift ({{ $shifts->count() }})</button>
</div>

<!-- Tab 1: Karyawan -->
<div id="master-karyawan" class="master-panel bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-zinc-900">Data Karyawan &amp; Admin</h2>
        <a href="{{ route('admin.users.index') }}" class="px-3.5 py-1.5 rounded-xl bg-zinc-900 text-white text-xs font-semibold hover:bg-zinc-800">Kelola Lengkap di Kelola Akun &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr>
                    <th class="py-2">Nama</th>
                    <th class="py-2">No. Telepon</th>
                    <th class="py-2">Divisi</th>
                    <th class="py-2">Tanggal Lahir</th>
                    <th class="py-2">Role</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach($users as $u)
                    <tr>
                        <td class="py-2 font-semibold text-zinc-800">{{ $u->name }}</td>
                        <td class="py-2 font-mono text-zinc-600">{{ $u->phone ?: '-' }}</td>
                        <td class="py-2 text-zinc-500">{{ $u->division?->name ?? 'Tanpa Divisi' }}</td>
                        <td class="py-2 text-zinc-600">{{ \App\Support\DateId::tanggal($u->dob) }}</td>
                        <td class="py-2">{{ strtoupper((string) $u->role) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 2: Divisi -->
<div id="master-divisi" class="master-panel hidden grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <h2 class="text-sm font-bold text-zinc-900 mb-3">Tambah Divisi</h2>
        <form method="POST" action="{{ route('admin.presensi.master.divisions.store') }}" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="name" placeholder="Nama divisi..." required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            <button type="submit" class="w-full py-2 rounded-xl bg-zinc-900 text-white font-semibold cursor-pointer">Simpan Divisi</button>
        </form>
    </div>
    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr><th class="py-2">Nama Divisi</th><th data-no-sort class="py-2 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach($divisions as $d)
                    <tr>
                        <td class="py-2 font-semibold text-zinc-800">{{ $d->name }}</td>
                        <td class="py-2 text-right">
                            <form method="POST" action="{{ route('admin.presensi.master.divisions.destroy', $d->id) }}" onsubmit="return confirm('Hapus divisi {{ $d->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 3: Lokasi -->
<div id="master-lokasi" class="master-panel hidden grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <h2 class="text-sm font-bold text-zinc-900 mb-3">Tambah Lokasi Absen</h2>
        <form method="POST" action="{{ route('admin.presensi.master.locations.store') }}" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="name" placeholder="Nama lokasi..." required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            <div class="grid grid-cols-2 gap-2">
                <input type="number" step="any" name="latitude" placeholder="Latitude" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                <input type="number" step="any" name="longitude" placeholder="Longitude" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <input type="number" name="radius" value="100" min="10" placeholder="Radius (meter)" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            <button type="submit" class="w-full py-2 rounded-xl bg-zinc-900 text-white font-semibold cursor-pointer">Simpan Lokasi</button>
        </form>
    </div>
    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr><th class="py-2">Nama</th><th class="py-2">Koordinat</th><th class="py-2">Radius</th><th data-no-sort class="py-2 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach($locations as $loc)
                    <tr>
                        <td class="py-2 font-semibold text-zinc-800">{{ $loc->name }}</td>
                        <td class="py-2 text-zinc-500">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                        <td class="py-2">{{ $loc->radius }} m</td>
                        <td class="py-2 text-right">
                            <form method="POST" action="{{ route('admin.presensi.master.locations.destroy', $loc->id) }}" onsubmit="return confirm('Hapus lokasi {{ $loc->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Tab 4: Shift -->
<div id="master-shift" class="master-panel hidden grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <h2 class="text-sm font-bold text-zinc-900 mb-3">Tambah Shift</h2>
        <form method="POST" action="{{ route('admin.presensi.master.shifts.store') }}" class="space-y-3 text-xs">
            @csrf
            <input type="text" name="name" placeholder="Nama shift (misal: Pagi 1)" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="block text-zinc-500 mb-1">Jam Masuk</label>
                    <input type="time" name="check_in_time" value="08:00" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block text-zinc-500 mb-1">Jam Pulang</label>
                    <input type="time" name="check_out_time" value="17:00" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <select name="division_id" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                <option value="">-- Semua / Tanpa Divisi --</option>
                @foreach($divisions as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                @endforeach
            </select>
            <select name="location_id" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                <option value="">-- Semua / Tanpa Lokasi --</option>
                @foreach($locations as $loc)
                    <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="w-full py-2 rounded-xl bg-zinc-900 text-white font-semibold cursor-pointer">Simpan Shift</button>
        </form>
    </div>
    <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr><th class="py-2">Shift</th><th class="py-2">Jam</th><th class="py-2">Divisi / Lokasi</th><th data-no-sort class="py-2 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach($shifts as $sh)
                    <tr>
                        <td class="py-2 font-semibold text-zinc-800">{{ $sh->name }}</td>
                        <td class="py-2">{{ $sh->checkInTime }} &ndash; {{ $sh->checkOutTime }}</td>
                        <td class="py-2 text-zinc-500">{{ $sh->division?->name ?? '-' }} &bull; {{ $sh->location?->name ?? '-' }}</td>
                        <td class="py-2 text-right">
                            <form method="POST" action="{{ route('admin.presensi.master.shifts.destroy', $sh->id) }}" onsubmit="return confirm('Hapus shift {{ $sh->name }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
function switchMasterTab(tab) {
    document.querySelectorAll('.master-panel').forEach(p => p.classList.add('hidden'));
    document.querySelectorAll('.master-tab').forEach(b => {
        const active = b.dataset.masterTab === tab;
        b.classList.toggle('bg-white', active);
        b.classList.toggle('text-zinc-900', active);
        b.classList.toggle('shadow-xs', active);
        b.classList.toggle('text-zinc-600', !active);
    });
    document.getElementById('master-' + tab)?.classList.remove('hidden');
}
</script>
@endpush
