@extends('layouts.app')

@section('title', 'Manajemen Admin')
@section('breadcrumb', 'Manajemen Admin')
@section('page_title', 'Manajemen Akun Admin Web Kantor')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Tambah Admin Lokal</h2>
        <p class="text-xs text-slate-500 mb-4">Admin yang login via API Presensi juga otomatis tersinkron ke tabel ini.</p>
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
                <input type="text" name="division_name" value="Head Office" class="w-full rounded-lg border border-slate-300 px-3 py-2">
            </div>
            <button type="submit" class="w-full py-2 rounded-xl bg-slate-900 text-white font-semibold hover:bg-slate-800">Tambah Akun Admin</button>
        </form>
    </div>

    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-5 shadow-sm">
        <h2 class="text-sm font-bold text-slate-900 mb-3">Daftar Admin Terdaftar ({{ $admins->count() }})</h2>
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
