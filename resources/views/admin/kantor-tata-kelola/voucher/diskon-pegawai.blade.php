@extends('layouts.app')

@section('title', 'Atur Diskon Pegawai')
@section('breadcrumb', 'Voucher / Atur Diskon Pegawai')
@section('page_title', 'Atur Diskon Pegawai')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Form Tambah Diskon Pegawai --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <h2 class="text-sm font-bold text-zinc-900">Tambah Diskon Pegawai</h2>
            <p class="text-xs text-zinc-500 mt-0.5 mb-4">
                Berlaku otomatis di kasir untuk pegawai yang nomor HP-nya (<code class="text-[11px] bg-zinc-100 px-1 rounded">08...</code>) terdaftar
                (saat ini <strong>{{ number_format($employeesWithPhone) }}</strong> pegawai punya nomor HP).
            </p>

            <form method="POST" action="{{ route('admin.voucher.diskon-pegawai.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Nama Diskon *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Diskon Pegawai 20%" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Tipe Diskon *</label>
                        <select name="discount_type" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                            <option value="percent" {{ old('discount_type') === 'percent' ? 'selected' : '' }}>Persen (%)</option>
                            <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Nilai Diskon *</label>
                        <input type="number" name="discount_value" value="{{ old('discount_value', 15) }}" min="1" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Unit Bisnis *</label>
                    <select name="applicable_unit" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        @foreach($units as $uKey => $uLabel)
                            <option value="{{ $uKey }}" {{ old('applicable_unit', 'all') === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer pt-1">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-zinc-300">
                    Aktifkan Diskon Pegawai Ini
                </label>

                <button type="submit" class="w-full rounded-xl bg-zinc-900 py-2.5 font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                    Simpan Diskon Pegawai
                </button>
            </form>
        </div>

        {{-- Daftar Diskon Pegawai --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-zinc-100">
                <div>
                    <h2 class="text-sm font-bold text-zinc-900">Daftar Diskon Pegawai ({{ $totalDiscounts }})</h2>
                    <p class="text-xs text-zinc-500 mt-0.5">Aturan diskon internal pegawai yang tersinkron langsung dengan kasir.</p>
                </div>
                <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama diskon..." class="rounded-xl border border-zinc-200 px-3 py-1.5 w-40">
                    <select name="status" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-zinc-900 px-3 py-1.5 font-semibold text-white cursor-pointer">Filter</button>
                </form>
            </div>

            <div class="space-y-3">
                @forelse($discounts as $d)
                    <div class="rounded-xl border border-zinc-200/80 p-4 hover:bg-zinc-50/50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-bold text-sm text-zinc-900">{{ $d->name }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $d->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $d->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                                <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-semibold text-zinc-700">
                                    {{ $units[$d->applicable_unit] ?? $d->applicable_unit }}
                                </span>
                            </div>
                            <div class="text-xs text-zinc-600 flex flex-wrap items-center gap-3">
                                <span>
                                    Nilai Diskon:
                                    <strong class="text-zinc-900">
                                        {{ $d->discount_type === 'percent' ? $d->discount_value . '%' : 'Rp ' . number_format($d->discount_value, 0, ',', '.') }}
                                    </strong>
                                </span>
                                <span>&bull; Terpakai: <strong class="text-zinc-900">{{ number_format($d->usages_count ?? 0) }}x</strong></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0 text-xs">
                            <button type="button" onclick="openEditEmpDiscount(@js($d))" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
                                Edit
                            </button>
                            <form method="POST" action="{{ route('admin.voucher.diskon-pegawai.toggle', $d) }}">
                                @csrf @method('PATCH')
                                <button type="submit" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-zinc-700 hover:bg-zinc-100 cursor-pointer">
                                    {{ $d->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                            </form>
                            <form method="POST" action="{{ route('admin.voucher.diskon-pegawai.destroy', $d) }}" onsubmit="return confirm('Hapus aturan diskon pegawai ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-zinc-400">Belum ada aturan diskon pegawai yang dibuat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Diskon Pegawai --}}
<div id="edit-emp-discount-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl border border-zinc-200">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Edit Diskon Pegawai</h3>
        <form id="edit-emp-discount-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Nama Diskon *</label>
                <input id="ed-name" type="text" name="name" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Tipe Diskon *</label>
                    <select id="ed-type" name="discount_type" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="percent">Persen (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Nilai Diskon *</label>
                    <input id="ed-value" type="number" name="discount_value" min="1" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Unit Bisnis *</label>
                <select id="ed-unit" name="applicable_unit" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    @foreach($units as $uKey => $uLabel)
                        <option value="{{ $uKey }}">{{ $uLabel }}</option>
                    @endforeach
                </select>
            </div>
            <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer">
                <input id="ed-active" type="checkbox" name="is_active" value="1" class="rounded border-zinc-300">
                Diskon Aktif
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditEmpDiscount()" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditEmpDiscount(d) {
        document.getElementById('edit-emp-discount-form').action = '/kantor/voucher/diskon-pegawai/' + d.id;
        document.getElementById('ed-name').value = d.name || '';
        document.getElementById('ed-type').value = d.discount_type || 'percent';
        document.getElementById('ed-value').value = d.discount_value || 0;
        document.getElementById('ed-unit').value = d.applicable_unit || 'all';
        document.getElementById('ed-active').checked = !!d.is_active;
        const m = document.getElementById('edit-emp-discount-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function closeEditEmpDiscount() {
        const m = document.getElementById('edit-emp-discount-modal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endsection
