@extends('layouts.app')

@section('title', $report->title)
@section('breadcrumb', 'Terima Laporan / Laporan Kehadiran / Detail')
@section('page_title', $report->title)

@php
    $payload = is_array($report->payload) ? $report->payload : [];
    $metrics = $payload['metrics'] ?? [];
    $rows = $payload['rows'] ?? [];
    $rowDetails = $payload['details'] ?? [];
    $leaveRows = $payload['leave_rows'] ?? [];
@endphp

@section('content')
<style>
    @media print {
        @page { size: A4 landscape; margin: 10mm; }
        .print-card { border: none !important; box-shadow: none !important; padding: 0 !important; }
        .print-table th, .print-table td { padding: 4px 6px !important; font-size: 10px !important; }
        .print-metrics { grid-template-columns: repeat(6, minmax(0, 1fr)) !important; gap: 6px !important; }
        .print-metrics > div { padding: 6px 8px !important; }
    }
</style>
<div class="space-y-6">
    @if (session('status'))
        <div class="no-print rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 flex flex-wrap items-center justify-between gap-2">
            <span>{{ session('status') }}</span>
            @if(session('archived_folder_id'))
                <a href="{{ route('admin.documents.index', ['folder' => session('archived_folder_id')]) }}" class="font-bold underline text-emerald-900">
                    Lihat di File &amp; Dokumen Kantor →
                </a>
            @endif
        </div>
    @endif

    {{-- Top Bar --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 flex-wrap">
                <h2 class="text-base font-bold text-zinc-900">{{ $report->title }}</h2>
                @if($report->status === 'received')
                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                        Sudah Diterima
                    </span>
                @else
                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                        Menunggu Diterima
                    </span>
                @endif
            </div>
            <p class="text-xs text-zinc-500 mt-1">
                Dilaporkan oleh <strong class="text-zinc-800">{{ $report->reported_by }}</strong>
                pada {{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                @if($report->period_label)
                    • Periode: <strong class="text-zinc-700">{{ $report->period_label }}</strong>
                @endif
            </p>
            @if($report->notes)
                <div class="mt-2 rounded-lg bg-zinc-50 border border-zinc-200/70 px-3 py-2 text-xs text-zinc-700">
                    <span class="font-semibold text-zinc-900">Catatan Pelapor:</span> {{ $report->notes }}
                </div>
            @endif
        </div>

        <div class="no-print flex items-center gap-2 shrink-0">
            <a href="{{ route('admin.terima-laporan.kehadiran') }}" class="rounded-xl border border-zinc-200 px-3.5 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 transition">
                ← Kembali
            </a>
            <button type="button" onclick="window.print()" class="rounded-xl border border-zinc-200 px-3.5 py-2 text-xs font-semibold text-zinc-700 hover:bg-zinc-50 transition cursor-pointer">
                Cetak / Print
            </button>
        </div>
    </div>

    {{-- Ringkasan Metrik --}}
    @if(!empty($metrics))
        <div class="print-metrics grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
            @foreach($metrics as $mLabel => $mValue)
                <div class="bg-white rounded-2xl border border-zinc-200/80 p-4 shadow-xs">
                    <div class="text-[11px] font-medium text-zinc-500">{{ $mLabel }}</div>
                    <div class="text-lg font-bold text-zinc-900 mt-1">{{ $mValue }}</div>
                </div>
            @endforeach
        </div>
    @endif

    {{-- Tabel Rekap Kehadiran --}}
    <div class="print-card bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-zinc-100">
            <div>
                <h3 class="text-sm font-bold text-zinc-900">Rekap Kehadiran Karyawan</h3>
                <p class="no-print text-xs text-zinc-500 mt-0.5">Menampilkan {{ count($rows) }} karyawan. Klik angka berwarna untuk melihat rincian tanggal, keterangan &amp; foto bukti.</p>
            </div>
            @if(!empty($rows))
                <input id="detail-search" type="text" placeholder="Cari nama / divisi..." oninput="filterDetailRows(this.value)" class="no-print w-full sm:w-64 rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
            @endif
        </div>

        @if(!empty($rows))
            <div class="mt-4 overflow-x-auto">
                <table class="print-table w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-200 bg-zinc-50/70 text-[11px] uppercase tracking-wider text-zinc-500">
                            <th class="px-3 py-2.5 text-left w-10">No</th>
                            <th class="px-3 py-2.5 text-left">Nama</th>
                            <th class="px-3 py-2.5 text-left">Divisi</th>
                            <th class="px-3 py-2.5 text-center leading-tight">Hari<br>Kerja</th>
                            <th class="px-3 py-2.5 text-center">Hadir</th>
                            <th class="px-3 py-2.5 text-center">Telat</th>
                            <th class="px-3 py-2.5 text-center">Izin</th>
                            <th class="px-3 py-2.5 text-center">Sakit</th>
                            <th class="px-3 py-2.5 text-center">Alpha</th>
                            <th class="px-3 py-2.5 text-center">OFF</th>
                            <th class="px-3 py-2.5 text-center">Lembur</th>
                            <th class="px-3 py-2.5 text-center leading-tight">Persen-<br>tase</th>
                        </tr>
                    </thead>
                    <tbody id="detail-table-body" class="divide-y divide-zinc-100">
                        @foreach($rows as $idx => $row)
                            @php
                                $namaJs = $row['nama'] ?? '-';
                                $hasDetails = !empty($rowDetails[$idx]);
                            @endphp
                            <tr class="hover:bg-zinc-50/70">
                                <td class="px-3 py-2.5 text-zinc-400">{{ $idx + 1 }}</td>
                                <td class="px-3 py-2.5 font-semibold text-zinc-900 whitespace-nowrap">{{ $row['nama'] ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-zinc-600 whitespace-nowrap">{{ $row['divisi'] ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-center text-zinc-700">{{ $row['hari_kerja'] ?? 0 }}</td>
                                <td class="px-3 py-2.5 text-center">
                                    @if(($row['hadir'] ?? 0) > 0 && $hasDetails)
                                        <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'hadir', 'Detail Hadir')" class="inline-flex min-w-[28px] justify-center rounded-md bg-emerald-50 px-1.5 py-0.5 font-semibold text-emerald-700 hover:bg-emerald-100 cursor-pointer">{{ $row['hadir'] }}</button>
                                    @else
                                        <span class="{{ ($row['hadir'] ?? 0) > 0 ? 'font-semibold text-emerald-700' : 'text-zinc-400' }}">{{ $row['hadir'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if(($row['telat'] ?? 0) > 0 && $hasDetails)
                                        <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'telat', 'Detail Keterlambatan')" class="inline-flex min-w-[28px] justify-center rounded-md bg-amber-50 px-1.5 py-0.5 font-semibold text-amber-700 hover:bg-amber-100 cursor-pointer">{{ $row['telat'] }}</button>
                                    @else
                                        <span class="{{ ($row['telat'] ?? 0) > 0 ? 'font-semibold text-amber-600' : 'text-zinc-400' }}">{{ $row['telat'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if(($row['izin'] ?? 0) > 0 && $hasDetails)
                                        <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'izin', 'Detail Izin')" class="inline-flex min-w-[28px] justify-center rounded-md bg-sky-50 px-1.5 py-0.5 font-semibold text-sky-700 hover:bg-sky-100 cursor-pointer">{{ $row['izin'] }}</button>
                                    @else
                                        <span class="{{ ($row['izin'] ?? 0) > 0 ? 'font-semibold text-sky-600' : 'text-zinc-400' }}">{{ $row['izin'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if(($row['sakit'] ?? 0) > 0 && $hasDetails)
                                        <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'sakit', 'Detail Sakit')" class="inline-flex min-w-[28px] justify-center rounded-md bg-violet-50 px-1.5 py-0.5 font-semibold text-violet-700 hover:bg-violet-100 cursor-pointer">{{ $row['sakit'] }}</button>
                                    @else
                                        <span class="{{ ($row['sakit'] ?? 0) > 0 ? 'font-semibold text-violet-600' : 'text-zinc-400' }}">{{ $row['sakit'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if(($row['alpha'] ?? 0) > 0 && $hasDetails)
                                        <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'alpha', 'Detail Alpha / Tidak Hadir')" class="inline-flex min-w-[28px] justify-center rounded-md bg-rose-50 px-1.5 py-0.5 font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">{{ $row['alpha'] }}</button>
                                    @else
                                        <span class="{{ ($row['alpha'] ?? 0) > 0 ? 'font-semibold text-rose-600' : 'text-zinc-400' }}">{{ $row['alpha'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if(($row['libur'] ?? 0) > 0 && $hasDetails)
                                        <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'libur', 'Detail Libur / OFF')" class="inline-flex min-w-[28px] justify-center rounded-md bg-zinc-100 px-1.5 py-0.5 font-semibold text-zinc-700 hover:bg-zinc-200 cursor-pointer">{{ $row['libur'] }}</button>
                                    @else
                                        <span class="text-zinc-500">{{ $row['libur'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center">
                                    @if(($row['lembur'] ?? 0) > 0 && $hasDetails)
                                        <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'lembur', 'Detail Lembur')" class="inline-flex min-w-[28px] justify-center rounded-md bg-indigo-50 px-1.5 py-0.5 font-semibold text-indigo-700 hover:bg-indigo-100 cursor-pointer">{{ $row['lembur'] }}</button>
                                    @else
                                        <span class="text-zinc-500">{{ $row['lembur'] ?? 0 }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-2.5 text-center font-bold text-zinc-900">{{ $row['persentase'] ?? '0%' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-10 text-center text-xs text-zinc-400">
                Tidak ada baris data pada periode laporan ini.
            </div>
        @endif
    </div>

    {{-- Rincian Izin & Sakit (Keterangan + Link Foto Bukti) --}}
    <div class="print-card bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <div class="pb-4 border-b border-zinc-100">
            <h3 class="text-sm font-bold text-zinc-900">Rincian Izin &amp; Sakit (Keterangan &amp; Foto Bukti)</h3>
            <p class="no-print text-xs text-zinc-500 mt-0.5">Daftar karyawan yang izin atau sakit pada periode laporan ini.</p>
        </div>

        @if(!empty($leaveRows))
            <div class="mt-4 overflow-x-auto">
                <table class="print-table w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="border-b border-zinc-200 bg-zinc-50/70 text-[11px] uppercase tracking-wider text-zinc-500">
                            <th class="px-3 py-2.5">Tanggal</th>
                            <th class="px-3 py-2.5">Nama</th>
                            <th class="px-3 py-2.5">Divisi</th>
                            <th class="px-3 py-2.5 text-center">Jenis</th>
                            <th class="px-3 py-2.5 text-center">Status</th>
                            <th class="px-3 py-2.5">Keterangan / Alasan</th>
                            <th class="px-3 py-2.5 text-center">Foto Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        @foreach($leaveRows as $lv)
                            <tr class="hover:bg-zinc-50/70">
                                <td class="px-3 py-2.5 whitespace-nowrap text-zinc-700">{{ $lv['tanggal'] ?? '-' }}</td>
                                <td class="px-3 py-2.5 font-semibold text-zinc-900 whitespace-nowrap">{{ $lv['nama'] ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-zinc-600 whitespace-nowrap">{{ $lv['divisi'] ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ ($lv['jenis'] ?? '') === 'SAKIT' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">
                                        {{ $lv['jenis'] ?? 'IZIN' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ ($lv['status'] ?? '') === 'APPROVED' ? 'bg-emerald-50 text-emerald-700' : (($lv['status'] ?? '') === 'REJECTED' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                        {{ $lv['status'] ?? 'PENDING' }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-zinc-700">{{ $lv['keterangan'] ?? '-' }}</td>
                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                    @if(!empty($lv['has_photo']) && !empty($lv['photo_url']))
                                        <button type="button" onclick="openLeavePhotoModal(@js($lv['photo_url']), @js(($lv['nama'] ?? '-') . ' (' . ($lv['tanggal'] ?? '') . ')'))" class="inline-flex items-center gap-1 rounded-lg bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                                            Lihat Foto Bukti
                                        </button>
                                    @else
                                        <span class="text-zinc-400">Tidak ada foto</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="py-8 text-center text-xs text-zinc-400">
                Tidak ada data izin atau sakit pada periode laporan ini.
            </div>
        @endif
    </div>

    {{-- Panel Terima Laporan & Arsipkan ke File Manager --}}
    <div class="no-print bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        @if($report->status === 'pending')
            <form method="POST" action="{{ route('admin.terima-laporan.kehadiran.receive', $report) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                @csrf
                <input type="text" name="receipt_note" placeholder="Tambahkan catatan penerimaan (opsional)..." class="flex-1 rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
                <button type="submit" class="inline-flex items-center justify-center gap-1.5 rounded-xl bg-zinc-900 px-5 py-2.5 text-xs font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                    Terima Laporan Ini
                </button>
            </form>
        @else
            <div class="text-xs text-emerald-700">
                Laporan ini telah diterima oleh <strong>{{ $report->received_by }}</strong>
                pada {{ $report->received_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB.
                @if($report->receipt_note)
                    Catatan: <em>"{{ $report->receipt_note }}"</em>
                @endif
            </div>
        @endif

        <form method="POST" action="{{ route('admin.terima-laporan.kehadiran.archive', $report) }}" class="pt-3 border-t border-zinc-100 flex flex-col sm:flex-row sm:items-center gap-3">
            @csrf
            <div class="text-xs font-semibold text-zinc-700 shrink-0">Folder Dokumen Tujuan:</div>
            <select name="folder_id" class="flex-1 rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900">
                @foreach($archiveFolders ?? [] as $node)
                    @php $f = $node['folder']; @endphp
                    <option value="{{ $f->id }}" {{ ($defaultArchiveFolderId ?? null) === $f->id ? 'selected' : '' }}>
                        {{ $node['path'] }} [{{ $f->division }}]
                    </option>
                @endforeach
            </select>
            <div class="flex items-center gap-2 shrink-0">
                <button type="submit" name="move" value="0" class="inline-flex items-center justify-center rounded-xl border border-emerald-600 bg-white px-4 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-50 transition cursor-pointer">
                    Simpan Salinan
                </button>
                <button type="submit" name="move" value="1" onclick="return confirm('Pindahkan laporan ini ke folder File Manager?')" class="inline-flex items-center justify-center rounded-xl bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 transition cursor-pointer">
                    Pindah ke File Manager
                </button>
            </div>
        </form>
    </div>
</div>

@include('admin.sub-bisnis.kehadiran._rekap-detail-modal', ['rowDetails' => $rowDetails])

<script>
    function filterDetailRows(q) {
        const needle = (q || '').toLowerCase().trim();
        document.querySelectorAll('#detail-table-body tr').forEach(tr => {
            tr.style.display = tr.innerText.toLowerCase().includes(needle) ? '' : 'none';
        });
    }
</script>
@endsection
