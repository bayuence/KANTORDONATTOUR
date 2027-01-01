@extends('layouts.app')

@section('title', 'Kelola Akun')
@section('breadcrumb', 'Kelola Akun')
@section('page_title', 'Kelola Akun Karyawan & Admin')

@section('content')
<!-- Akun Admin Web Kantor -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <h2 class="text-sm font-bold text-slate-900 mb-3">Admin dengan Akses Web Kantor ({{ $admins->count() }})</h2>
    <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2">Nama</th>
                        <th class="py-2">Divisi</th>
                        <th class="py-2">Tanggal Lahir</th>
                        <th class="py-2">Login Terakhir</th>
                        <th class="py-2">Status</th>
                        <th data-no-sort class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($admins as $adm)
                        <tr>
                            <td class="py-2.5">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-full bg-slate-900 text-white text-[11px] font-bold flex items-center justify-center overflow-hidden uppercase shrink-0">
                                        @if(!empty($adm->photo_url))
                                            <img src="{{ $adm->photo_url }}" alt="{{ $adm->name }}" class="w-full h-full object-cover">
                                        @else
                                            {{ substr($adm->name, 0, 1) }}
                                        @endif
                                    </div>
                                    <span class="font-semibold text-slate-800">{{ $adm->name }}</span>
                                </div>
                            </td>
                            <td class="py-2.5 text-slate-600">{{ $adm->division_name ?? '-' }}</td>
                            <td class="py-2.5 text-slate-600">{{ \App\Support\DateId::tanggal($adm->dob) }}</td>
                            <td class="py-2.5 text-slate-500">{{ \App\Support\DateId::tanggalJam($adm->last_login_at, 'Belum pernah') }}</td>
                            <td class="py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $adm->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $adm->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right whitespace-nowrap space-x-2">
                                <button
                                    type="button"
                                    onclick="openEditModal({{ $adm->id }}, @js($adm->name), @js($adm->dob?->format('Y-m-d')), @js($adm->division_name ?? ''), {{ $adm->is_active ? 'true' : 'false' }})"
                                    class="text-slate-700 hover:text-slate-900 font-semibold hover:underline"
                                >
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.users.toggle', $adm) }}" class="inline">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="text-amber-600 hover:underline font-semibold">
                                        {{ $adm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                @if($adm->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.destroy', $adm) }}" class="inline" onsubmit="return confirm('Hapus akun admin {{ $adm->name }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline font-semibold">Hapus</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
    </div>
</div>

<!-- Directory Lengkap Semua Akun Karyawan (Tanpa Scrollbar Internal) -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h2 class="text-sm font-bold text-slate-900">Daftar Lengkap Akun Karyawan ({{ $totalEmployees }} Akun)</h2>
            <p class="text-xs text-slate-500">Data live seluruh karyawan &amp; admin dari sistem Presensi Donattour</p>
        </div>

        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama karyawan..." class="rounded-lg border border-slate-300 px-3 py-1.5">
            <select name="division" class="rounded-lg border border-slate-300 px-3 py-1.5">
                <option value="">Semua Divisi</option>
                @foreach($divisions as $div)
                    <option value="{{ $div }}" {{ $selectedDivision === $div ? 'selected' : '' }}>{{ $div }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-slate-900 text-white font-semibold hover:bg-slate-800">Filter</button>
            @if($search !== '' || $selectedDivision !== '')
                <a href="{{ route('admin.users.index') }}" class="px-3 py-1.5 rounded-lg bg-slate-100 text-slate-700 font-semibold">Reset</a>
            @endif
            <button type="button" onclick="openEmployeeCreateModal()" class="px-3.5 py-1.5 rounded-lg bg-emerald-600 text-white font-semibold hover:bg-emerald-700 cursor-pointer">+ Tambah Akun</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table data-sortable class="w-full text-left text-xs">
            <thead class="text-slate-500 border-b border-slate-200">
                <tr>
                    <th class="py-2.5">Karyawan</th>
                    <th class="py-2.5">No. Telepon</th>
                    <th class="py-2.5">Divisi</th>
                    <th class="py-2.5">Tanggal Lahir</th>
                    <th class="py-2.5">Role</th>
                    <th data-no-sort class="py-2.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($employees as $emp)
                    <tr>
                        <td class="py-2.5">
                            <div class="flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full bg-slate-900 text-white text-[11px] font-bold flex items-center justify-center overflow-hidden uppercase shrink-0">
                                    @if(!empty($emp['photo']))
                                        <img src="{{ $emp['photo'] }}" alt="{{ $emp['name'] }}" class="w-full h-full object-cover">
                                    @else
                                        {{ substr($emp['name'], 0, 1) }}
                                    @endif
                                </div>
                                <span class="font-semibold text-slate-800">{{ $emp['name'] }}</span>
                            </div>
                        </td>
                        <td class="py-2.5 font-mono text-slate-600">{{ $emp['phone'] ?: '-' }}</td>
                        <td class="py-2.5 text-slate-600">{{ $emp['division'] }}</td>
                        <td class="py-2.5 text-slate-600">
                            {{ \App\Support\DateId::tanggal($emp['dob'] ?? null) }}
                        </td>
                        <td class="py-2.5">
                            @if($emp['role'] === 'ADMIN')
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-semibold text-[11px]">Admin</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium text-[11px]">Karyawan</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-right whitespace-nowrap space-x-2">
                            @if(!empty($emp['id']))
                                <button
                                    type="button"
                                    onclick="openEmployeeEditModal(@js($emp['id']), @js($emp['name']), @js($emp['dob'] ?? ''), @js($emp['phone'] ?? ''), @js($emp['division_id'] ?? ''), @js(strtolower($emp['role'])))"
                                    class="text-slate-700 hover:text-slate-900 font-semibold hover:underline cursor-pointer"
                                >
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.users.employees.destroy', $emp['id']) }}" class="inline" onsubmit="return confirm('Hapus akun {{ $emp['name'] }} dari sistem Presensi?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-6 text-center text-slate-400">
                            {{ $presensiOnline ? 'Tidak ada akun karyawan yang cocok dengan filter.' : 'Tidak dapat memuat daftar karyawan dari API Presensi.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Edit Akun Admin -->
<div id="edit-admin-modal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-sm font-bold text-slate-900">Edit Akun Admin</h3>
            <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-700">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="edit-admin-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf
            @method('PUT')
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="name" id="edit_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tanggal Lahir (DOB)</label>
                <input type="date" name="dob" id="edit_dob" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Divisi</label>
                <input type="text" name="division_name" id="edit_division" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <label class="flex items-center gap-2 pt-1">
                <input type="checkbox" name="is_active" id="edit_active" value="1" class="rounded border-slate-300">
                <span class="font-semibold text-slate-700">Akun Aktif</span>
            </label>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah / Edit Akun Karyawan -->
<div id="employee-modal" class="hidden fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-md p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 id="employee-modal-title" class="text-sm font-bold text-slate-900">Tambah Akun Karyawan</h3>
            <button type="button" onclick="closeEmployeeModal()" class="text-slate-400 hover:text-slate-700 text-lg">&times;</button>
        </div>

        <form id="employee-form" method="POST" action="{{ route('admin.users.employees.store') }}" class="space-y-3 text-xs">
            @csrf
            <input type="hidden" name="_method" id="emp_method" value="POST">
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="name" id="emp_name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tanggal Lahir (DOB)</label>
                <input type="date" name="dob" id="emp_dob" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nomor Telepon (Opsional, format 08...)</label>
                <input type="text" name="phone" id="emp_phone" pattern="08[0-9]{6,28}" placeholder="Contoh: 081234567890" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Divisi</label>
                <select name="division_id" id="emp_division_id" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="">Tanpa Divisi</option>
                    @foreach($divisionOptions as $divOpt)
                        <option value="{{ $divOpt->id }}">{{ $divOpt->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Role</label>
                <select name="role" id="emp_role" class="w-full rounded-lg border border-slate-300 px-3 py-2">
                    <option value="employee">Karyawan</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="pt-3 flex justify-end gap-2">
                <button type="button" onclick="closeEmployeeModal()" class="px-4 py-2 rounded-xl bg-slate-100 text-slate-700 font-semibold">Batal</button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function openEditModal(id, name, dob, division, isActive) {
    const modal = document.getElementById('edit-admin-modal');
    const form = document.getElementById('edit-admin-form');
    form.action = `{{ url('/kantor/akun') }}/${id}`;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_dob').value = dob || '';
    document.getElementById('edit_division').value = division || '';
    document.getElementById('edit_active').checked = Boolean(isActive);
    modal.classList.remove('hidden');
}

function closeEditModal() {
    document.getElementById('edit-admin-modal').classList.add('hidden');
}

function openEmployeeCreateModal() {
    document.getElementById('employee-modal-title').textContent = 'Tambah Akun Karyawan';
    document.getElementById('employee-form').action = @json(route('admin.users.employees.store'));
    document.getElementById('emp_method').value = 'POST';
    document.getElementById('emp_name').value = '';
    document.getElementById('emp_dob').value = '';
    document.getElementById('emp_phone').value = '';
    document.getElementById('emp_division_id').value = '';
    document.getElementById('emp_role').value = 'employee';
    document.getElementById('employee-modal').classList.remove('hidden');
}

function openEmployeeEditModal(id, name, dob, phone, divisionId, role) {
    document.getElementById('employee-modal-title').textContent = 'Edit Akun Karyawan';
    document.getElementById('employee-form').action = `{{ url('/kantor/akun/karyawan') }}/${id}`;
    document.getElementById('emp_method').value = 'PUT';
    document.getElementById('emp_name').value = name || '';
    document.getElementById('emp_dob').value = dob || '';
    document.getElementById('emp_phone').value = phone || '';
    document.getElementById('emp_division_id').value = divisionId || '';
    document.getElementById('emp_role').value = role === 'admin' ? 'admin' : 'employee';
    document.getElementById('employee-modal').classList.remove('hidden');
}

function closeEmployeeModal() {
    document.getElementById('employee-modal').classList.add('hidden');
}
</script>
@endpush
