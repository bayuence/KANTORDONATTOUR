@extends('layouts.app')

@section('title', 'Riwayat Transaksi Member')
@section('breadcrumb', 'Membership / Riwayat Transaksi')
@section('page_title', 'Riwayat Transaksi Member Lintas Sub-Bisnis')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Transaksi Member</div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">{{ $transactions->count() }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Belanja Member</div>
            <div class="text-2xl font-bold text-emerald-700 mt-1">Rp {{ number_format($totalSpent, 0, ',', '.') }}</div>
        </div>
    </div>

    {{-- Daftar Riwayat Transaksi --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <form method="GET" action="{{ route('admin.membership.riwayat') }}" class="flex flex-wrap items-end gap-2.5 pb-3 border-b border-zinc-100 text-xs">
            <div>
                <label class="block text-[11px] font-semibold text-zinc-600 mb-1">Member</label>
                <select name="member_id" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                    <option value="">Semua Member</option>
                    @foreach($members as $m)
                        <option value="{{ $m->id }}" {{ $memberId === $m->id ? 'selected' : '' }}>{{ $m->name }} ({{ $m->phone }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-zinc-600 mb-1">Sub-Bisnis</label>
                <select name="unit" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
                    <option value="all">Semua Unit</option>
                    @foreach($units as $uKey => $uLabel)
                        <option value="{{ $uKey }}" {{ $unit === $uKey ? 'selected' : '' }}>{{ $uLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-zinc-600 mb-1">Dari</label>
                <input type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
            </div>
            <div>
                <label class="block text-[11px] font-semibold text-zinc-600 mb-1">Sampai</label>
                <input type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-zinc-200 px-2.5 py-1.5">
            </div>
            <button type="submit" class="rounded-xl bg-zinc-900 px-3.5 py-1.5 font-semibold text-white cursor-pointer">Filter</button>
            @if($memberId || $unit !== 'all' || $startDate || $endDate)
                <a href="{{ route('admin.membership.riwayat') }}" class="rounded-xl bg-zinc-100 px-3 py-1.5 font-semibold text-zinc-700">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table data-sortable class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-zinc-200 text-[11px] uppercase tracking-wider text-zinc-500">
                        <th class="py-2 pr-3">Waktu</th>
                        <th class="py-2 pr-3">Member</th>
                        <th class="py-2 pr-3">Sub-Bisnis &amp; Nota</th>
                        <th class="py-2 pr-3 text-right">Belanja</th>
                        <th data-no-sort class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($transactions as $trx)
                        <tr class="hover:bg-zinc-50/70">
                            <td class="py-2.5 pr-3 whitespace-nowrap text-zinc-500" data-sort="{{ $trx->transacted_at?->timestamp }}">
                                {{ $trx->transacted_at?->format('d/m/Y H:i') }}
                            </td>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-zinc-900">{{ $trx->member?->name ?? '-' }}</div>
                                <div class="text-[11px] text-zinc-500 font-mono">{{ $trx->member?->phone ?? '-' }}</div>
                            </td>
                            <td class="py-2.5 pr-3">
                                <div class="font-semibold text-zinc-800">{{ $units[$trx->business_unit] ?? $trx->business_unit }}</div>
                                <div class="text-[11px] text-zinc-500">
                                    {{ $trx->order_ref ? "Nota: {$trx->order_ref}" : '' }}
                                    {{ $trx->notes ? ($trx->order_ref ? ' • ' : '') . $trx->notes : '' }}
                                </div>
                            </td>
                            <td class="py-2.5 pr-3 text-right font-bold text-zinc-900 whitespace-nowrap">Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.membership.riwayat.destroy', $trx) }}" onsubmit="return confirm('Hapus riwayat transaksi ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-600 hover:underline font-semibold cursor-pointer">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-zinc-400">Belum ada riwayat transaksi member.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
