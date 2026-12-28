@extends('layouts.app')

@section('title', 'Persetujuan Izin & Sakit')
@section('breadcrumb', 'Kehadiran / Persetujuan Izin & Sakit')
@section('page_title', 'Persetujuan Izin & Sakit')

@section('content')
<div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-bold text-zinc-900">Daftar Pengajuan Izin &amp; Sakit ({{ $leaves->count() }})</h2>
        <form method="GET" action="{{ route('admin.presensi.izin') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="month" name="month" value="{{ $monthFilter }}" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
            <select name="status" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="approved" {{ $statusFilter === 'approved' ? 'selected' : '' }}>Approved</option>
                <option value="rejected" {{ $statusFilter === 'rejected' ? 'selected' : '' }}>Rejected</option>
            </select>
            @if($monthFilter !== '' || $statusFilter !== 'all')
                <a href="{{ route('admin.presensi.izin') }}" class="px-3 py-1.5 rounded-xl bg-zinc-100 text-zinc-700 font-semibold">Reset</a>
            @endif
        </form>
    </div>

    <div class="overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-zinc-500 border-b border-zinc-200">
                <tr>
                    <th class="py-2.5">Tanggal</th>
                    <th class="py-2.5">Karyawan</th>
                    <th class="py-2.5">Jenis &amp; Alasan</th>
                    <th class="py-2.5">Status</th>
                    <th data-no-sort class="py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse($leaves as $lv)
                    <tr>
                        <td class="py-2.5 whitespace-nowrap" data-sort="{{ $lv->requestDate }}">{{ \App\Support\DateId::tanggal($lv->requestDate) }}</td>
                        <td class="py-2.5 font-semibold text-zinc-800">
                            {{ $lv->user?->name ?? '-' }}
                            <span class="block text-[11px] font-normal text-zinc-400">{{ $lv->user?->division?->name ?? '-' }}</span>
                        </td>
                        <td class="py-2.5 text-zinc-600">
                            <span class="font-semibold text-zinc-800">{{ ucfirst((string) $lv->type) }}</span>
                            <span class="text-zinc-400">({{ strtolower((string) $lv->type) === 'izin' ? 'Potong Gaji' : 'Tidak Potong Gaji' }})</span>
                            @if(!empty($lv->reason))
                                <div class="text-zinc-500 mt-0.5">{{ $lv->reason }}</div>
                            @endif
                        </td>
                        <td class="py-2.5">
                            <span class="px-2 py-0.5 rounded-full font-semibold text-[11px] {{ strtolower((string) $lv->status) === 'approved' ? 'bg-emerald-50 text-emerald-700' : (strtolower((string) $lv->status) === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                {{ $lv->status }}
                            </span>
                            @if(!empty($lv->approvedBy))
                                <span class="block text-[10px] text-zinc-400 mt-0.5">Oleh: {{ $lv->approvedBy }}</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-right whitespace-nowrap space-x-1">
                            <button type="button" onclick="openLeavePhoto(@js($lv->id), @js(($lv->user?->name ?? '-') . ' — ' . ucfirst((string) $lv->type)))" class="px-2 py-1 rounded-lg bg-zinc-100 text-zinc-700 font-semibold hover:bg-zinc-200 cursor-pointer">Foto</button>
                            <form method="POST" action="{{ route('admin.presensi.izin.update', $lv->id) }}" class="inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="approved">
                                <button type="submit" class="px-2 py-1 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('admin.presensi.izin.update', $lv->id) }}" class="inline">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="px-2 py-1 rounded-lg bg-rose-600 text-white font-semibold hover:bg-rose-700 cursor-pointer">Tolak</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-zinc-400">Tidak ada pengajuan izin/sakit.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div id="leave-photo-modal" class="hidden fixed inset-0 z-50 bg-zinc-950/60 backdrop-blur-xs flex items-center justify-center p-4" onclick="if (event.target === this) closeLeavePhoto()">
    <div class="bg-white rounded-2xl border border-zinc-200 shadow-2xl w-full max-w-md p-5 space-y-3">
        <div class="flex items-center justify-between">
            <h3 id="leave-photo-title" class="text-sm font-bold text-zinc-900">Foto Bukti</h3>
            <button type="button" onclick="closeLeavePhoto()" class="text-zinc-400 hover:text-zinc-700 text-lg">&times;</button>
        </div>
        <div id="leave-photo-body" class="rounded-xl bg-zinc-100 min-h-[200px] flex items-center justify-center overflow-hidden text-xs text-zinc-500">Memuat foto...</div>
    </div>
</div>
@endsection

@push('scripts')
<script>
async function openLeavePhoto(id, title) {
    const modal = document.getElementById('leave-photo-modal');
    const body = document.getElementById('leave-photo-body');
    document.getElementById('leave-photo-title').textContent = title;
    body.innerHTML = 'Memuat foto...';
    modal.classList.remove('hidden');
    try {
        const res = await fetch(`{{ url('/kantor/presensi/foto/leave') }}/${encodeURIComponent(id)}`);
        const data = await res.json();
        if (!res.ok || !data?.photo) {
            body.innerHTML = data?.message || 'Foto bukti tidak tersedia.';
            return;
        }
        body.innerHTML = `<img src="${data.photo}" class="w-full max-h-[70vh] object-contain rounded-xl">`;
    } catch {
        body.innerHTML = 'Gagal memuat foto.';
    }
}
function closeLeavePhoto() {
    document.getElementById('leave-photo-modal').classList.add('hidden');
}
</script>
@endpush
