@extends('layouts.app')

@section('title', 'Kelola Akun')
@section('breadcrumb', 'Kelola Akun')
@section('page_title', 'Kelola Akun Karyawan & Admin')

@section('content')
<!-- Directory Lengkap Semua Akun Karyawan (Live Presensi) -->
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
        </form>
    </div>

    <div class="overflow-x-auto max-h-96">
        <table class="w-full text-left text-xs">
            <thead class="text-slate-500 border-b border-slate-200 sticky top-0 bg-white">
                <tr>
                    <th class="py-2.5">Karyawan</th>
                    <th class="py-2.5">Divisi</th>
                    <th class="py-2.5">Role</th>
                    <th class="py-2.5 text-right">Status Hari Ini</th>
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
                        <td class="py-2.5 text-slate-600">{{ $emp['division'] }}</td>
                        <td class="py-2.5">
                            @if($emp['role'] === 'ADMIN')
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200 font-semibold text-[11px]">Admin</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-medium text-[11px]">Karyawan</span>
                            @endif
                        </td>
                        <td class="py-2.5 text-right">
                            @if($emp['present_today'])
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[11px]">Hadir</span>
                            @else
                                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 text-[11px]">Belum / Off</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-6 text-center text-slate-400">
                            {{ $presensiOnline ? 'Tidak ada akun karyawan yang cocok dengan filter.' : 'Tidak dapat memuat daftar karyawan dari API Presensi.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Akun Admin Web Kantor -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-2">Tambah Akses Admin Kantor</h2>
        <p class="text-xs text-slate-500 mb-4">Admin yang login via API Presensi juga otomatis tersinkron ke daftar ini.</p>
        <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Nama Lengkap</label>
                <input type="text" name="name" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Tanggal Lahir (DOB)</label>
                <input type="date" name="dob" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <div>
                <label class="block font-semibold text-slate-600 mb-1">Divisi</label>
                <input type="text" name="division_name" value="IT" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">Tambah Akun Admin</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Admin dengan Akses Web Kantor ({{ $admins->count() }})</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="py-2">Nama</th>
                        <th class="py-2">Divisi</th>
                        <th class="py-2">Tanggal Lahir</th>
                        <th class="py-2">Login Terakhir</th>
                        <th class="py-2">Status</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($admins as $adm)
                        <tr>
                            <td class="py-2.5 font-semibold text-slate-800">{{ $adm->name }}</td>
                            <td class="py-2.5 text-slate-500">{{ $adm->division_name ?? '-' }}</td>
                            <td class="py-2.5 text-slate-500">{{ $adm->dob?->format('Y-m-d') }}</td>
                            <td class="py-2.5 text-slate-500">{{ $adm->last_login_at?->diffForHumans() ?? 'Belum pernah' }}</td>
                            <td class="py-2.5">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $adm->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $adm->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.users.toggle', $adm) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="text-amber-600 hover:underline font-semibold">
                                        {{ $adm->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
