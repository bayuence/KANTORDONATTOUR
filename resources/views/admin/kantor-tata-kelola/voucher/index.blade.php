@extends('layouts.app')

@section('title', 'Voucher')
@section('breadcrumb', 'Kantor & Tata Kelola / Voucher')
@section('page_title', 'Voucher & Promo Event')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Form Buat Voucher --}}
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <h2 class="text-sm font-bold text-zinc-900">Buat Voucher Baru</h2>
            <p class="text-xs text-zinc-500 mt-0.5 mb-4">Atur kode promo, besaran diskon, dan jadwal berlaku (tanggal, bulan, tahun, dan jam).</p>

            <form method="POST" action="{{ route('admin.voucher.store') }}" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Kode Voucher *</label>
                    <div class="flex gap-2">
                        <input id="v-code" type="text" name="code" value="{{ old('code') }}" required placeholder="AKHIRTAHUN2026" class="flex-1 uppercase rounded-xl border border-zinc-200 px-3 py-2 font-mono text-zinc-900">
                        <button type="button" onclick="generateVoucherCode('v-code')" class="rounded-xl border border-zinc-200 px-3 py-2 font-semibold text-zinc-700 hover:bg-zinc-50 cursor-pointer">Acak</button>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Nama Event / Promo *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Diskon Akhir Tahun" class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-zinc-900">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Jenis Diskon *</label>
                        <select name="discount_type" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                            <option value="percent" {{ old('discount_type') === 'percent' ? 'selected' : '' }}>Persen (%)</option>
                            <option value="fixed" {{ old('discount_type') === 'fixed' ? 'selected' : '' }}>Nominal (Rp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Nilai Diskon *</label>
                        <input type="number" name="discount_value" value="{{ old('discount_value', 10) }}" min="1" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Maks. Potongan (Rp)</label>
                        <input type="number" name="max_discount" value="{{ old('max_discount') }}" min="0" placeholder="Opsional" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Min. Belanja (Rp)</label>
                        <input type="number" name="min_purchase" value="{{ old('min_purchase', 0) }}" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Kuota Pemakaian</label>
                        <input type="number" name="quota" value="{{ old('quota') }}" min="1" placeholder="Tak terbatas" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-zinc-700 mb-1">Unit Bisnis *</label>
                        <select name="applicable_unit" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                            @foreach($units as $uKey => $uLabel)
                                <option value="{{ $uKey }}" {{ old('applicable_unit', 'all') === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Mulai Berlaku (Tgl, Bln, Thn, Jam WIB) *</label>
                    <input type="datetime-local" name="starts_at" value="{{ old('starts_at', now('Asia/Jakarta')->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>

                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Berakhir Pada (Tgl, Bln, Thn, Jam WIB) *</label>
                    <input type="datetime-local" name="ends_at" value="{{ old('ends_at', now('Asia/Jakarta')->addDays(7)->endOfDay()->format('Y-m-d\TH:i')) }}" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>

                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Keterangan (Opsional)</label>
                    <textarea name="description" rows="2" placeholder="Syarat & ketentuan promo..." class="w-full rounded-xl border border-zinc-200 px-3 py-2">{{ old('description') }}</textarea>
                </div>

                <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" checked class="rounded border-zinc-300">
                    Aktifkan Voucher Sekarang
                </label>

                <button type="submit" class="w-full rounded-xl bg-zinc-900 py-2.5 font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                    Simpan Voucher
                </button>
            </form>
        </div>

        {{-- Daftar Voucher --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-3 border-b border-zinc-100">
                <div>
                    <h2 class="text-sm font-bold text-zinc-900">Daftar Voucher ({{ $totalVouchers }})</h2>
                    <p class="text-xs text-zinc-500 mt-0.5">Pantau masa berlaku, kuota, dan status aktif voucher.</p>
                </div>
                <form method="GET" action="{{ route('admin.voucher.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode / nama..." class="w-40 rounded-xl border border-zinc-200 px-3 py-1.5">
                    <select name="status" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                        <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                        <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Aktif</option>
                        <option value="scheduled" {{ $statusFilter === 'scheduled' ? 'selected' : '' }}>Terjadwal</option>
                        <option value="expired" {{ $statusFilter === 'expired' ? 'selected' : '' }}>Kadaluarsa</option>
                        <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-zinc-900 px-3 py-1.5 font-semibold text-white cursor-pointer">Cari</button>
                </form>
            </div>

            <div class="space-y-3">
                @forelse($vouchers as $v)
                    @php
                        $st = $v->runtimeStatus();
                        $badgeMap = [
                            'active' => ['Aktif', 'bg-emerald-50 text-emerald-700'],
                            'scheduled' => ['Terjadwal', 'bg-sky-50 text-sky-700'],
                            'expired' => ['Kadaluarsa', 'bg-rose-50 text-rose-700'],
                            'exhausted' => ['Kuota Habis', 'bg-amber-50 text-amber-700'],
                            'inactive' => ['Nonaktif', 'bg-zinc-100 text-zinc-600'],
                        ];
                        [$stLabel, $stClass] = $badgeMap[$st] ?? ['Nonaktif', 'bg-zinc-100 text-zinc-600'];
                    @endphp
                    <div class="rounded-xl border border-zinc-200/80 p-4 hover:bg-zinc-50/40 transition space-y-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="px-2.5 py-0.5 rounded-lg bg-zinc-900 text-white font-mono text-xs font-bold">{{ $v->code }}</span>
                                    <span class="font-bold text-sm text-zinc-900">{{ $v->name }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $stClass }}">{{ $stLabel }}</span>
                                </div>
                                <div class="text-xs text-zinc-600 mt-1.5">
                                    Diskon:
                                    <strong class="text-zinc-900">
                                        @if($v->discount_type === 'percent')
                                            {{ $v->discount_value }}%
                                            @if($v->max_discount)
                                                (maks. Rp {{ number_format($v->max_discount, 0, ',', '.') }})
                                            @endif
                                        @else
                                            Rp {{ number_format($v->discount_value, 0, ',', '.') }}
                                        @endif
                                    </strong>
                                    &bull; Min. Belanja: <strong>Rp {{ number_format($v->min_purchase, 0, ',', '.') }}</strong>
                                    &bull; Unit: <strong>{{ $units[$v->applicable_unit] ?? $v->applicable_unit }}</strong>
                                    &bull; Kuota: <strong>{{ $v->quota !== null ? "{$v->used_count}/{$v->quota}" : "{$v->used_count} (Tak terbatas)" }}</strong>
                                </div>
                                <div class="text-[11px] text-zinc-500 mt-1">
                                    Berlaku: <strong>{{ $v->starts_at?->format('d/m/Y H:i') }} WIB</strong> s/d <strong>{{ $v->ends_at?->format('d/m/Y H:i') }} WIB</strong>
                                </div>
                                @if($v->description)
                                    <div class="text-[11px] text-zinc-500 mt-1 italic">{{ $v->description }}</div>
                                @endif
                            </div>

                            <div class="flex items-center gap-2 shrink-0 text-xs">
                                <button type="button" onclick="openEditVoucher(@js($v))" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-zinc-800 hover:bg-zinc-100 cursor-pointer">
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('admin.voucher.toggle', $v) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-zinc-700 hover:bg-zinc-100 cursor-pointer">
                                        {{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.voucher.destroy', $v) }}" onsubmit="return confirm('Hapus voucher ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-zinc-200 px-2.5 py-1 font-semibold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="py-10 text-center text-xs text-zinc-400">Belum ada voucher yang dibuat.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>

{{-- Modal Edit Voucher --}}
<div id="edit-voucher-modal" style="z-index: 9990;" class="fixed inset-0 hidden items-center justify-center bg-zinc-900/50 p-4">
    <div class="w-full max-w-lg rounded-2xl bg-white p-5 shadow-xl border border-zinc-200 max-h-[90vh] overflow-y-auto">
        <h3 class="text-sm font-bold text-zinc-900 mb-3">Edit Voucher</h3>
        <form id="edit-voucher-form" method="POST" action="" class="space-y-3 text-xs">
            @csrf @method('PUT')
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Kode Voucher *</label>
                    <input id="ev-code" type="text" name="code" required class="w-full uppercase rounded-xl border border-zinc-200 px-3 py-2 font-mono">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Nama Event *</label>
                    <input id="ev-name" type="text" name="name" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Jenis Diskon *</label>
                    <select id="ev-type" name="discount_type" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        <option value="percent">Persen (%)</option>
                        <option value="fixed">Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Nilai Diskon *</label>
                    <input id="ev-value" type="number" name="discount_value" min="1" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Maks. Potongan (Rp)</label>
                    <input id="ev-max" type="number" name="max_discount" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Min. Belanja (Rp)</label>
                    <input id="ev-min" type="number" name="min_purchase" min="0" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Kuota</label>
                    <input id="ev-quota" type="number" name="quota" min="1" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Unit Bisnis *</label>
                    <select id="ev-unit" name="applicable_unit" class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                        @foreach($units as $uKey => $uLabel)
                            <option value="{{ $uKey }}">{{ $uLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Mulai Berlaku *</label>
                    <input id="ev-start" type="datetime-local" name="starts_at" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
                <div>
                    <label class="block font-semibold text-zinc-700 mb-1">Berakhir Pada *</label>
                    <input id="ev-end" type="datetime-local" name="ends_at" required class="w-full rounded-xl border border-zinc-200 px-3 py-2">
                </div>
            </div>
            <div>
                <label class="block font-semibold text-zinc-700 mb-1">Keterangan</label>
                <textarea id="ev-desc" name="description" rows="2" class="w-full rounded-xl border border-zinc-200 px-3 py-2"></textarea>
            </div>
            <label class="flex items-center gap-2 font-semibold text-zinc-700 cursor-pointer">
                <input id="ev-active" type="checkbox" name="is_active" value="1" class="rounded border-zinc-300">
                Voucher Aktif
            </label>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="closeEditVoucher()" class="rounded-xl border border-zinc-200 px-4 py-2 font-semibold text-zinc-700 cursor-pointer">Batal</button>
                <button type="submit" class="rounded-xl bg-zinc-900 px-4 py-2 font-semibold text-white cursor-pointer">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function generateVoucherCode(inputId) {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let code = 'DONAT-';
        for (let i = 0; i < 6; i++) {
            code += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        document.getElementById(inputId).value = code;
    }

    function toLocalInput(str) {
        if (!str) return '';
        return String(str).replace(' ', 'T').slice(0, 16);
    }

    function openEditVoucher(v) {
        document.getElementById('edit-voucher-form').action = '/kantor/voucher/' + v.id;
        document.getElementById('ev-code').value = v.code || '';
        document.getElementById('ev-name').value = v.name || '';
        document.getElementById('ev-type').value = v.discount_type || 'percent';
        document.getElementById('ev-value').value = v.discount_value || 0;
        document.getElementById('ev-max').value = v.max_discount ?? '';
        document.getElementById('ev-min').value = v.min_purchase ?? 0;
        document.getElementById('ev-quota').value = v.quota ?? '';
        document.getElementById('ev-unit').value = v.applicable_unit || 'all';
        document.getElementById('ev-start').value = toLocalInput(v.starts_at);
        document.getElementById('ev-end').value = toLocalInput(v.ends_at);
        document.getElementById('ev-desc').value = v.description || '';
        document.getElementById('ev-active').checked = !!v.is_active;

        const m = document.getElementById('edit-voucher-modal');
        m.classList.remove('hidden');
        m.classList.add('flex');
    }

    function closeEditVoucher() {
        const m = document.getElementById('edit-voucher-modal');
        m.classList.add('hidden');
        m.classList.remove('flex');
    }
</script>
@endsection
