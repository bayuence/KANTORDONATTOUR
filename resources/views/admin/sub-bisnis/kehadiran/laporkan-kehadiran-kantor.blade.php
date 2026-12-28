@extends('layouts.app')

@section('title', 'Laporkan Kantor')
@section('breadcrumb', 'Kehadiran / Laporkan Kantor')
@section('page_title', 'Laporkan Rekap Kehadiran ke Kantor')

@section('content')
<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-700">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Filter Rentang Tanggal & Kirim Laporan --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
            <form method="GET" action="{{ route('admin.presensi.laporkan-kehadiran-kantor') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="start_date" class="block text-xs font-semibold text-zinc-700 mb-1">Dari Tanggal</label>
                    <input id="start_date" type="date" name="start_date" value="{{ $startDate }}" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-semibold text-zinc-700 mb-1">Sampai Tanggal</label>
                    <input id="end_date" type="date" name="end_date" value="{{ $endDate }}" class="rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
                </div>
                <button type="submit" class="rounded-xl border border-zinc-300 bg-zinc-50 px-4 py-2 text-xs font-semibold text-zinc-800 hover:bg-zinc-100 transition cursor-pointer">
                    Tampilkan Rekap
                </button>
            </form>

            <form method="POST" action="{{ route('admin.presensi.laporkan-kehadiran-kantor.store') }}" class="flex flex-col sm:flex-row sm:items-end gap-3 flex-1 lg:max-w-xl">
                @csrf
                <input type="hidden" name="start_date" value="{{ $startDate }}">
                <input type="hidden" name="end_date" value="{{ $endDate }}">
                <div class="flex-1">
                    <label for="notes" class="block text-xs font-semibold text-zinc-700 mb-1">Catatan Laporan (Opsional)</label>
                    <input id="notes" type="text" name="notes" value="{{ old('notes') }}" placeholder="Contoh: Rekap periode tanggal {{ $startDate }} s/d {{ $endDate }}..." class="w-full rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
                </div>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-xs font-semibold text-white hover:bg-zinc-800 transition cursor-pointer shrink-0">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                    Kirim Laporan ke Kantor
                </button>
            </form>
        </div>

        {{-- Ringkasan Metrik Periode --}}
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 pt-2 border-t border-zinc-100">
            @foreach($metrics as $mLabel => $mValue)
                <div class="rounded-xl bg-zinc-50 border border-zinc-200/70 px-3.5 py-2.5">
                    <div class="text-[11px] font-medium text-zinc-500">{{ $mLabel }}</div>
                    <div class="text-lg font-bold text-zinc-900 mt-0.5">{{ $mValue }}</div>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Tabel Rekap Bulanan / Rentang Tanggal --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-zinc-100">
            <div>
                <h2 class="text-sm font-bold text-zinc-900">Tabel Rekap Kehadiran ({{ $startDate }} s/d {{ $endDate }})</h2>
                <p class="text-xs text-zinc-500 mt-0.5">Klik angka berwarna (Hadir, Telat, Izin, Sakit, Alpha, OFF, Lembur) untuk melihat rincian tanggal, keterangan &amp; foto bukti.</p>
            </div>
            <input id="rekap-search" type="text" placeholder="Cari nama / divisi..." oninput="filterTableRows('rekap-tbody', this.value)" class="w-full sm:w-64 rounded-xl border border-zinc-200 px-3 py-2 text-xs text-zinc-900 focus:border-zinc-900 focus:outline-none">
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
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
                <tbody id="rekap-tbody" class="divide-y divide-zinc-100">
                    @forelse($rekapRows as $idx => $row)
                        @php $namaJs = $row['nama']; @endphp
                        <tr class="hover:bg-zinc-50/70">
                            <td class="px-3 py-2.5 text-zinc-400">{{ $idx + 1 }}</td>
                            <td class="px-3 py-2.5 font-semibold text-zinc-900 whitespace-nowrap">{{ $row['nama'] }}</td>
                            <td class="px-3 py-2.5 text-zinc-600 whitespace-nowrap">{{ $row['divisi'] }}</td>
                            <td class="px-3 py-2.5 text-center text-zinc-700">{{ $row['hari_kerja'] }}</td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['hadir'] > 0)
                                    <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'hadir', 'Detail Hadir')" class="inline-flex min-w-[28px] justify-center rounded-md bg-emerald-50 px-1.5 py-0.5 font-semibold text-emerald-700 hover:bg-emerald-100 cursor-pointer">{{ $row['hadir'] }}</button>
                                @else
                                    <span class="text-zinc-400">0</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['telat'] > 0)
                                    <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'telat', 'Detail Keterlambatan')" class="inline-flex min-w-[28px] justify-center rounded-md bg-amber-50 px-1.5 py-0.5 font-semibold text-amber-700 hover:bg-amber-100 cursor-pointer">{{ $row['telat'] }}</button>
                                @else
                                    <span class="text-zinc-400">0</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['izin'] > 0)
                                    <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'izin', 'Detail Izin')" class="inline-flex min-w-[28px] justify-center rounded-md bg-sky-50 px-1.5 py-0.5 font-semibold text-sky-700 hover:bg-sky-100 cursor-pointer">{{ $row['izin'] }}</button>
                                @else
                                    <span class="text-zinc-400">0</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['sakit'] > 0)
                                    <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'sakit', 'Detail Sakit')" class="inline-flex min-w-[28px] justify-center rounded-md bg-violet-50 px-1.5 py-0.5 font-semibold text-violet-700 hover:bg-violet-100 cursor-pointer">{{ $row['sakit'] }}</button>
                                @else
                                    <span class="text-zinc-400">0</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['alpha'] > 0)
                                    <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'alpha', 'Detail Alpha / Tidak Hadir')" class="inline-flex min-w-[28px] justify-center rounded-md bg-rose-50 px-1.5 py-0.5 font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">{{ $row['alpha'] }}</button>
                                @else
                                    <span class="text-zinc-400">0</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['libur'] > 0)
                                    <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'libur', 'Detail Libur / OFF')" class="inline-flex min-w-[28px] justify-center rounded-md bg-zinc-100 px-1.5 py-0.5 font-semibold text-zinc-700 hover:bg-zinc-200 cursor-pointer">{{ $row['libur'] }}</button>
                                @else
                                    <span class="text-zinc-400">0</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if($row['lembur'] > 0)
                                    <button type="button" onclick="openRekapDetail({{ $idx }}, @js($namaJs), 'lembur', 'Detail Lembur')" class="inline-flex min-w-[28px] justify-center rounded-md bg-indigo-50 px-1.5 py-0.5 font-semibold text-indigo-700 hover:bg-indigo-100 cursor-pointer">{{ $row['lembur'] }}</button>
                                @else
                                    <span class="text-zinc-400">0</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center font-bold text-zinc-900">{{ $row['persentase'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="px-3 py-8 text-center text-zinc-400">Tidak ada data rekap pada rentang tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Rincian Keterangan & Foto Bukti Izin / Sakit --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <div class="pb-4 border-b border-zinc-100">
            <h2 class="text-sm font-bold text-zinc-900">Rincian Izin &amp; Sakit ({{ $startDate }} s/d {{ $endDate }})</h2>
            <p class="text-xs text-zinc-500 mt-0.5">Menampilkan keterangan alasan izin/sakit beserta link foto bukti agar jelas saat diterima kantor.</p>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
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
                    @forelse($leaveRows as $lv)
                        <tr class="hover:bg-zinc-50/70">
                            <td class="px-3 py-2.5 whitespace-nowrap text-zinc-700">{{ $lv['tanggal'] }}</td>
                            <td class="px-3 py-2.5 font-semibold text-zinc-900 whitespace-nowrap">{{ $lv['nama'] }}</td>
                            <td class="px-3 py-2.5 text-zinc-600 whitespace-nowrap">{{ $lv['divisi'] }}</td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $lv['jenis'] === 'SAKIT' ? 'bg-violet-50 text-violet-700' : 'bg-sky-50 text-sky-700' }}">
                                    {{ $lv['jenis'] }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $lv['status'] === 'APPROVED' ? 'bg-emerald-50 text-emerald-700' : ($lv['status'] === 'REJECTED' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700') }}">
                                    {{ $lv['status'] }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-zinc-700">{{ $lv['keterangan'] }}</td>
                            <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                @if(!empty($lv['has_photo']))
                                    <button type="button" onclick="openLeavePhotoModal(@js($lv['photo_url']), @js($lv['nama'] . ' (' . $lv['tanggal'] . ')'))" class="inline-flex items-center gap-1 rounded-lg bg-zinc-900 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-zinc-800 transition cursor-pointer">
                                        Lihat Foto
                                    </button>
                                @else
                                    <span class="text-zinc-400">Tidak ada foto</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-8 text-center text-zinc-400">Tidak ada pengajuan izin atau sakit pada rentang tanggal ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Riwayat Laporan Terkirim --}}
    <div class="bg-white rounded-2xl border border-zinc-200/80 p-5 shadow-xs">
        <div class="flex items-center justify-between pb-4 border-b border-zinc-100">
            <div>
                <h2 class="text-sm font-bold text-zinc-900">Riwayat Laporan Terkirim ke Kantor</h2>
                <p class="text-xs text-zinc-500 mt-0.5">Klik <strong>Buka Laporan</strong> untuk melihat arsip laporan yang sudah dikirim.</p>
            </div>
            <a href="{{ route('admin.terima-laporan.kehadiran') }}" class="text-xs font-semibold text-zinc-700 hover:text-zinc-900 underline">
                Menu Terima Laporan →
            </a>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200 bg-zinc-50/70 text-[11px] uppercase tracking-wider text-zinc-500">
                        <th class="px-3 py-2.5">Waktu Kirim</th>
                        <th class="px-3 py-2.5">Laporan</th>
                        <th class="px-3 py-2.5">Pelapor</th>
                        <th class="px-3 py-2.5">Catatan</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-3 py-2.5 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse($sentReports as $rep)
                        <tr>
                            <td class="px-3 py-3 whitespace-nowrap text-zinc-500">
                                {{ $rep->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                            </td>
                            <td class="px-3 py-3 font-semibold text-zinc-900">{{ $rep->title }}</td>
                            <td class="px-3 py-3 text-zinc-700">{{ $rep->reported_by }}</td>
                            <td class="px-3 py-3 text-zinc-500 max-w-xs truncate">{{ $rep->notes ?? '-' }}</td>
                            <td class="px-3 py-3 whitespace-nowrap">
                                @if($rep->status === 'received')
                                    <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700">
                                        Diterima ({{ $rep->received_by }})
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-700">
                                        Menunggu Diterima
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-center whitespace-nowrap">
                                <a href="{{ route('admin.terima-laporan.kehadiran.show', $rep) }}" class="inline-flex items-center rounded-lg border border-zinc-200 px-2.5 py-1 text-[11px] font-semibold text-zinc-700 hover:bg-zinc-100 transition">
                                    Buka Laporan
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-3 py-8 text-center text-zinc-400">Belum ada laporan kehadiran yang dikirim ke kantor.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@include('admin.sub-bisnis.kehadiran._rekap-detail-modal', ['rowDetails' => $rowDetails])

<script>
    function filterTableRows(tbodyId, q) {
        const needle = (q || '').toLowerCase().trim();
        document.querySelectorAll('#' + tbodyId + ' tr').forEach(tr => {
            tr.style.display = tr.innerText.toLowerCase().includes(needle) ? '' : 'none';
        });
    }
</script>
@endsection
