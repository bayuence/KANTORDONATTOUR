<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $report->title }} — KANTORDONATTOUR</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; color: #18181b; margin: 24px; font-size: 12px; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        .meta { color: #52525b; font-size: 11px; margin-bottom: 16px; }
        .metrics { display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px; margin-bottom: 18px; }
        .metric { border: 1px solid #e4e4e7; border-radius: 8px; padding: 8px 10px; background: #fafafa; }
        .metric-label { font-size: 10px; color: #71717a; }
        .metric-val { font-size: 15px; font-weight: 700; margin-top: 2px; }
        h2 { font-size: 14px; margin: 18px 0 8px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        th, td { border: 1px solid #e4e4e7; padding: 6px 8px; text-align: left; }
        th { background: #f4f4f5; font-size: 10px; text-transform: uppercase; color: #52525b; }
        .tc { text-align: center; }
        .note { background: #f4f4f5; padding: 8px 10px; border-radius: 6px; margin-bottom: 14px; }
        @media print { body { margin: 10mm; } .no-print { display: none; } }
    </style>
</head>
<body>
    @php
        $payload = is_array($report->payload) ? $report->payload : [];
        $metrics = $payload['metrics'] ?? [];
        $rows = $payload['rows'] ?? [];
        $leaveRows = $payload['leave_rows'] ?? [];
    @endphp

    <div class="no-print" style="margin-bottom: 14px;">
        <button onclick="window.print()" style="padding: 6px 12px; background: #18181b; color: #fff; border: none; border-radius: 6px; cursor: pointer;">Cetak / Print PDF</button>
    </div>

    <h1>{{ $report->title }}</h1>
    <div class="meta">
        Periode: <strong>{{ $report->period_label ?? '-' }}</strong> &bull;
        Dilaporkan oleh: <strong>{{ $report->reported_by }}</strong> ({{ $report->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB) &bull;
        Diterima oleh: <strong>{{ $report->received_by ?? '-' }}</strong> ({{ $report->received_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '-' }} WIB)
    </div>

    @if($report->notes)
        <div class="note"><strong>Catatan Pelapor:</strong> {{ $report->notes }}</div>
    @endif
    @if($report->receipt_note)
        <div class="note"><strong>Catatan Penerima:</strong> {{ $report->receipt_note }}</div>
    @endif

    @if(!empty($metrics))
        <div class="metrics">
            @foreach($metrics as $k => $v)
                <div class="metric">
                    <div class="metric-label">{{ $k }}</div>
                    <div class="metric-val">{{ $v }}</div>
                </div>
            @endforeach
        </div>
    @endif

    <h2>Rekap Kehadiran Karyawan</h2>
    @if(!empty($rows))
        @php $headers = array_keys($rows[0]); @endphp
        <table>
            <thead>
                <tr>
                    <th class="tc">No</th>
                    @foreach($headers as $h)
                        <th>{{ str_replace('_', ' ', $h) }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach($rows as $idx => $r)
                    <tr>
                        <td class="tc">{{ $idx + 1 }}</td>
                        @foreach($headers as $h)
                            <td>{{ $r[$h] ?? '-' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    @else
        <p>Tidak ada data rekap.</p>
    @endif

    @if(!empty($leaveRows))
        <h2>Rincian Izin &amp; Sakit</h2>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Nama</th>
                    <th>Divisi</th>
                    <th>Jenis</th>
                    <th>Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($leaveRows as $lv)
                    <tr>
                        <td>{{ $lv['tanggal'] ?? '-' }}</td>
                        <td>{{ $lv['nama'] ?? '-' }}</td>
                        <td>{{ $lv['divisi'] ?? '-' }}</td>
                        <td>{{ $lv['jenis'] ?? '-' }}</td>
                        <td>{{ $lv['status'] ?? '-' }}</td>
                        <td>{{ $lv['keterangan'] ?? '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
