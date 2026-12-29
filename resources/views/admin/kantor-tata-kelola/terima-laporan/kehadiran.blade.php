@extends('layouts.app')

@section('title', 'Terima Laporan Kehadiran')
@section('breadcrumb', 'Terima Laporan / Laporan Kehadiran')
@section('page_title', 'Terima Laporan Kehadiran')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 flex flex-wrap items-center justify-between gap-2">
            <span>{{ session('status') }}</span>
            @if(session('archived_folder_id'))
                <a href="{{ route('admin.documents.index', ['folder' => session('archived_folder_id')]) }}" class="font-bold underline text-emerald-900">
                    Lihat di File &amp; Dokumen Kantor →
                </a>
            @endif
        </div>
    @endif

    {{-- Statistik --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Total Laporan Masuk</div>
            <div class="text-2xl font-bold text-zinc-900 mt-1">{{ $counts['all'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Menunggu Diterima</div>
            <div class="text-2xl font-bold text-amber-600 mt-1">{{ $counts['pending'] }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
            <div class="text-xs font-medium text-zinc-500">Sudah Diterima</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">{{ $counts['received'] }}</div>
        </div>
    </div>

    {{-- Filter & Aksi Massal --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            @foreach(['all' => 'Semua (' . $counts['all'] . ')', 'pending' => 'Menunggu (' . $counts['pending'] . ')', 'received' => 'Diterima (' . $counts['received'] . ')'] as $key => $label)
                <a href="{{ route('admin.terima-laporan.kehadiran', ['status' => $key]) }}"
                   class="px-3 py-1.5 rounded-xl text-xs font-semibold transition {{ $status === $key ? 'bg-zinc-900 text-white' : 'bg-zinc-100 text-zinc-600 hover:bg-zinc-200' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        @if($counts['pending'] > 0)
            <form method="POST" action="{{ route('admin.terima-laporan.kehadiran.receive-all') }}">
                @csrf
                <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                    Terima Semua Menunggu ({{ $counts['pending'] }})
                </button>
            </form>
        @endif
    </div>

    {{-- Daftar Laporan --}}
    <div class="space-y-4">
        @forelse($reports as $rep)
            @php
                $payload = is_array($rep->payload) ? $rep->payload : [];
                $metrics = $payload['metrics'] ?? [];
                $rows = $payload['rows'] ?? [];
            @endphp
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
                <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-sm font-bold text-zinc-900">{{ $rep->title }}</h3>
                            @if($rep->status === 'received')
                                <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                    Sudah Diterima
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                                    Menunggu Diterima
                                </span>
                            @endif
                        </div>
                        <div class="text-xs text-zinc-500 mt-1">
                            Dilaporkan oleh <strong class="text-zinc-800">{{ $rep->reported_by }}</strong>
                            pada {{ $rep->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                        </div>
                        @if($rep->notes)
                            <div class="mt-2 rounded-lg bg-zinc-50 border border-zinc-200/70 px-3 py-2 text-xs text-zinc-700">
                                <span class="font-semibold text-zinc-900">Catatan Pelapor:</span> {{ $rep->notes }}
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('admin.terima-laporan.kehadiran.show', $rep) }}" class="rounded-xl bg-zinc-900 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-zinc-800 transition">
                            Buka Laporan
                        </a>
                        <form method="POST" action="{{ route('admin.terima-laporan.kehadiran.destroy', $rep) }}" onsubmit="return confirm('Hapus arsip laporan ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-xl border border-zinc-200 px-3 py-1.5 text-xs font-medium text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                Hapus
                            </button>
                        </form>
                    </div>
                </div>

                {{-- Ringkasan Angka Laporan --}}
                @if(!empty($metrics))
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                        @foreach($metrics as $mLabel => $mValue)
                            <div class="rounded-xl bg-zinc-50 border border-zinc-200/60 px-3 py-2">
                                <div class="text-[11px] text-zinc-500 truncate">{{ $mLabel }}</div>
                                <div class="text-sm font-bold text-zinc-900 mt-0.5">{{ $mValue }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Detail Tabel Snapshot --}}
                @if(!empty($rows))
                    <details class="group rounded-xl border border-zinc-200/80 bg-zinc-50/40">
                        <summary class="cursor-pointer px-4 py-2.5 text-xs font-semibold text-zinc-700 hover:text-zinc-900 select-none">
                            Lihat Detail Data ({{ count($rows) }} baris)
                        </summary>
                        <div class="px-4 pb-4 overflow-x-auto">
                            @php $headers = array_keys($rows[0]); @endphp
                            <table class="w-full text-left text-xs mt-1">
                                <thead>
                                    <tr class="border-b border-zinc-200 text-[11px] uppercase tracking-wider text-zinc-500">
                                        @foreach($headers as $h)
                                            <th class="py-2 pr-4">{{ str_replace('_', ' ', $h) }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-zinc-200/60">
                                    @foreach($rows as $r)
                                        <tr>
                                            @foreach($headers as $h)
                                                <td class="py-2 pr-4 text-zinc-700 whitespace-nowrap">{{ $r[$h] ?? '-' }}</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </details>
                @endif

                {{-- Aksi Terima Laporan --}}
                @if($rep->status === 'pending')
                    <form method="POST" action="{{ route('admin.terima-laporan.kehadiran.receive', $rep) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 pt-2 border-t border-zinc-100">
                        @csrf
                        <input type="text" name="receipt_note" placeholder="Catatan penerimaan (opsional)..." class="flex-1 rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
                        <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                            Terima Laporan
                        </button>
                    </form>
                @else
                    <div class="pt-2 border-t border-zinc-100 text-xs text-emerald-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            Diterima oleh <strong>{{ $rep->received_by }}</strong>
                            pada {{ $rep->received_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            @if($rep->receipt_note)
                                — Catatan: <em>"{{ $rep->receipt_note }}"</em>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('admin.terima-laporan.kehadiran.archive', $rep) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <select name="folder_id" class="rounded-xl border border-zinc-200 px-2.5 py-1.5 text-[11px] text-zinc-900">
                                @foreach($archiveFolders ?? [] as $node)
                                    @php $f = $node['folder']; @endphp
                                    <option value="{{ $f->id }}" {{ ($defaultArchiveFolderId ?? null) === $f->id ? 'selected' : '' }}>
                                        {{ $node['path'] }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit" name="move" value="0" class="rounded-xl border border-emerald-600 bg-white px-3 py-1.5 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-50 cursor-pointer whitespace-nowrap">
                                Simpan Salinan
                            </button>
                            <button type="submit" name="move" value="1" onclick="return confirm('Pindahkan laporan ini ke folder File Manager? (Laporan akan dipindah dari daftar Terima Laporan)')" class="rounded-xl bg-emerald-600 px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-700 cursor-pointer whitespace-nowrap">
                                Pindah ke File Manager
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-zinc-200/80 p-10 text-center text-xs text-zinc-400">
                Belum ada laporan kehadiran yang masuk. Kirim laporan dari menu <strong>Kehadiran → Laporkan Kantor</strong>.
            </div>
        @endforelse
    </div>
</div>
@endsection
