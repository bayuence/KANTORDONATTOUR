@extends('layouts.app')

@section('title', 'Voucher Aktif')
@section('breadcrumb', 'Voucher / Voucher Aktif')
@section('page_title', 'Monitoring Voucher Aktif')

@section('content')
<div class="space-y-6">
    {{-- Ringkasan --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Sedang Berjalan</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">{{ number_format($activeCount) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Terjadwal</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ number_format($scheduledCount) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Pemakaian</div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">{{ number_format($totalUsages) }}x</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Diskon Diberikan</div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">Rp {{ number_format($totalDiscountGiven, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Filter Unit --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-sm font-bold text-zinc-900">Perkembangan Voucher Aktif &amp; Terjadwal</h2>
            <p class="text-xs text-zinc-500">Pantau sisa kuota, persentase pemakaian, dan hitung mundur masa berlaku secara real-time.</p>
        </div>
        <form method="GET" class="flex items-center gap-2 text-xs">
            <select name="unit" onchange="this.form.submit()" class="rounded-xl border border-zinc-200 px-3 py-2 font-medium text-zinc-700">
                <option value="all" {{ $unitFilter === 'all' ? 'selected' : '' }}>Semua Unit Bisnis</option>
                @foreach($units as $uKey => $uLabel)
                    @if($uKey !== 'all')
                        <option value="{{ $uKey }}" {{ $unitFilter === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                    @endif
                @endforeach
            </select>
            <a href="{{ route('admin.voucher.index') }}" class="rounded-xl bg-zinc-900 px-3.5 py-2 font-semibold text-white hover:bg-zinc-800 transition">
                + Atur Voucher
            </a>
        </form>
    </div>

    {{-- Daftar Kartu Monitoring --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @forelse($vouchers as $v)
            @php
                $status = $v->runtimeStatus();
                $used = (int) $v->used_count;
                $quota = $v->quota;
                $remaining = $quota !== null ? max(0, $quota - $used) : null;
                $percent = ($quota !== null && $quota > 0) ? min(100, round(($used / $quota) * 100, 1)) : null;
                $discountSum = (int) ($v->usages_sum_discount_amount ?? 0);
                $targetIso = $status === 'scheduled'
                    ? $v->starts_at->copy()->timezone('Asia/Jakarta')->toIso8601String()
                    : $v->ends_at->copy()->timezone('Asia/Jakarta')->toIso8601String();
            @endphp
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="rounded-lg bg-zinc-900 px-2.5 py-1 font-mono text-xs font-bold text-white tracking-wider">{{ $v->code }}</span>
                            @if($status === 'active')
                                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">Aktif</span>
                            @else
                                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">Terjadwal</span>
                            @endif
                            <span class="rounded-full bg-zinc-100 px-2.5 py-0.5 text-[11px] font-semibold text-zinc-700">
                                {{ $units[$v->applicable_unit] ?? $v->applicable_unit }}
                            </span>
                        </div>
                        <h3 class="text-sm font-bold text-zinc-900 mt-2">{{ $v->name }}</h3>
                        <p class="text-xs text-zinc-500 mt-0.5">
                            Diskon:
                            <strong class="text-zinc-800">
                                {{ $v->discount_type === 'percent' ? $v->discount_value . '%' : 'Rp ' . number_format($v->discount_value, 0, ',', '.') }}
                            </strong>
                            @if($v->max_discount)
                                (Maks. Rp {{ number_format($v->max_discount, 0, ',', '.') }})
                            @endif
                            &bull; Min. Belanja Rp {{ number_format($v->min_purchase, 0, ',', '.') }}
                        </p>
                    </div>
                    <div class="text-right shrink-0">
                        <div class="text-[11px] text-zinc-400 font-medium">
                            {{ $status === 'scheduled' ? 'Mulai Dalam' : 'Sisa Waktu' }}
                        </div>
                        <div
                            class="voucher-countdown font-mono text-xs font-bold mt-0.5 {{ $status === 'scheduled' ? 'text-amber-600' : 'text-emerald-700' }}"
                            data-target="{{ $targetIso }}"
                            data-mode="{{ $status }}"
                        >
                            Menghitung...
                        </div>
                    </div>
                </div>

                {{-- Progress Kuota --}}
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-zinc-600">
                            Terpakai: <strong class="text-zinc-900">{{ number_format($used) }}</strong>
                            @if($quota !== null)
                                / {{ number_format($quota) }} (Sisa <strong class="text-emerald-700">{{ number_format($remaining) }}</strong>)
                            @else
                                (Kuota Unlimited)
                            @endif
                        </span>
                        @if($percent !== null)
                            <span class="font-bold text-zinc-900">{{ $percent }}%</span>
                        @endif
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-zinc-100 overflow-hidden">
                        @if($percent !== null)
                            <div class="h-full rounded-full {{ $percent >= 90 ? 'bg-rose-500' : ($percent >= 60 ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $percent }}%"></div>
                        @else
                            <div class="h-full rounded-full bg-emerald-500/60 w-full"></div>
                        @endif
                    </div>
                </div>

                <div class="pt-2 border-t border-zinc-100 flex items-center justify-between text-[11px] text-zinc-500">
                    <span>Periode: {{ $v->starts_at->format('d/m/Y H:i') }} s/d {{ $v->ends_at->format('d/m/Y H:i') }} WIB</span>
                    <span>Total Diskon: <strong class="text-zinc-800">Rp {{ number_format($discountSum, 0, ',', '.') }}</strong></span>
                </div>
            </div>
        @empty
            <div class="md:col-span-2 bg-white rounded-2xl border border-zinc-200/80 p-10 text-center text-xs text-zinc-400">
                Tidak ada voucher aktif atau terjadwal saat ini.
            </div>
        @endforelse
    </div>
</div>

<script>
    function updateVoucherCountdowns() {
        const now = Date.now();
        document.querySelectorAll('.voucher-countdown').forEach((el) => {
            const target = Date.parse(el.dataset.target);
            if (Number.isNaN(target)) return;
            const diffMs = target - now;
            if (diffMs <= 0) {
                el.textContent = el.dataset.mode === 'scheduled' ? 'Sudah Mulai' : 'Berakhir';
                return;
            }
            const totalSec = Math.floor(diffMs / 1000);
            const days = Math.floor(totalSec / 86400);
            const hours = Math.floor((totalSec % 86400) / 3600);
            const mins = Math.floor((totalSec % 3600) / 60);
            const secs = totalSec % 60;
            const pad = (n) => String(n).padStart(2, '0');
            el.textContent = (days > 0 ? days + 'h ' : '') + pad(hours) + ':' + pad(mins) + ':' + pad(secs);
        });
    }
    updateVoucherCountdowns();
    setInterval(updateVoucherCountdowns, 1000);
</script>
@endsection
