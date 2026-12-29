@extends('layouts.app')

@section('title', 'Riwayat Voucher')
@section('breadcrumb', 'Voucher / Riwayat Voucher')
@section('page_title', 'Riwayat Penggunaan Voucher')

@section('content')
<div class="space-y-6">
    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Pemakaian Voucher</div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">{{ number_format($totalUsages) }}x</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Potongan Diskon</div>
            <div class="text-2xl font-bold text-rose-600 mt-1">Rp {{ number_format($totalDiscount, 0, ',', '.') }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Transaksi Bersih</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format($totalFinal, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Filter & Tabel --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2 text-xs">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari kode voucher, no. nota, nama..." class="rounded-xl border border-zinc-200 px-3 py-2">
            <select name="unit" class="rounded-xl border border-zinc-200 px-3 py-2">
                <option value="all" {{ $unitFilter === 'all' ? 'selected' : '' }}>Semua Unit Bisnis</option>
                @foreach($units as $uKey => $uLabel)
                    @if($uKey !== 'all')
                        <option value="{{ $uKey }}" {{ $unitFilter === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                    @endif
                @endforeach
            </select>
            <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-zinc-200 px-3 py-2">
            <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-zinc-200 px-3 py-2">
            <div class="flex gap-2">
                <button type="submit" class="flex-1 rounded-xl bg-zinc-900 px-3 py-2 font-semibold text-white hover:bg-zinc-800 cursor-pointer">Filter</button>
                <a href="{{ route('admin.voucher.riwayat') }}" class="rounded-xl border border-zinc-200 px-3 py-2 font-semibold text-zinc-700 hover:bg-zinc-50">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-zinc-200 text-[11px] uppercase tracking-wider text-zinc-400">
                        <th class="py-2.5 pr-3">Waktu Pakai</th>
                        <th class="py-2.5 px-3">Kode Voucher</th>
                        <th class="py-2.5 px-3">Sub-Bisnis</th>
                        <th class="py-2.5 px-3">No. Nota</th>
                        <th class="py-2.5 px-3">Pemesan / Member</th>
                        <th class="py-2.5 px-3 text-right">Subtotal</th>
                        <th class="py-2.5 px-3 text-right">Diskon</th>
                        <th class="py-2.5 pl-3 text-right">Total Akhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($usages as $u)
                        <tr class="hover:bg-zinc-50/70">
                            <td class="py-2.5 pr-3 text-zinc-600 whitespace-nowrap">{{ $u->used_at->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-3">
                                <span class="rounded-md bg-zinc-900 px-2 py-0.5 font-mono text-[11px] font-bold text-white">{{ $u->voucher_code }}</span>
                                @if($u->voucher)
                                    <div class="text-[11px] text-zinc-500 mt-0.5">{{ $u->voucher->name }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-zinc-700 font-medium">{{ $units[$u->business_unit] ?? $u->business_unit }}</td>
                            <td class="py-2.5 px-3 font-mono text-zinc-700">{{ $u->order_ref ?: '-' }}</td>
                            <td class="py-2.5 px-3">
                                <div class="font-medium text-zinc-900">{{ $u->customer_name ?: '-' }}</div>
                                @if($u->member_phone)
                                    <div class="text-[11px] text-zinc-500">{{ $u->member_phone }}</div>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-right text-zinc-600">Rp {{ number_format($u->subtotal, 0, ',', '.') }}</td>
                            <td class="py-2.5 px-3 text-right font-semibold text-rose-600">-Rp {{ number_format($u->discount_amount, 0, ',', '.') }}</td>
                            <td class="py-2.5 pl-3 text-right font-bold text-zinc-900">Rp {{ number_format($u->final_total, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-10 text-center text-zinc-400">Belum ada riwayat penggunaan voucher dari transaksi kasir.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($usages->hasPages())
            <div class="pt-2">{{ $usages->links() }}</div>
        @endif
    </div>
</div>
@endsection
