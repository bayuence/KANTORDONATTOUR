<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AyamBridgeService
{
    public function select(string $sql, array $params = []): array
    {
        $res = $this->request($sql, $params, 'select');

        return is_array($res['rows'] ?? null) ? $res['rows'] : [];
    }

    public function selectOne(string $sql, array $params = []): ?array
    {
        $rows = $this->select($sql, $params);

        return $rows[0] ?? null;
    }

    public function execute(string $sql, array $params = []): int
    {
        $res = $this->request($sql, $params, 'execute');

        return (int) ($res['affectedRows'] ?? 0);
    }

    private function request(string $sql, array $params, string $mode): array
    {
        $url = (string) config('kantordonattour.ayam_bridge.url');
        $token = (string) config('kantordonattour.ayam_bridge.token');
        $timeout = (int) config('kantordonattour.ayam_bridge.timeout', 15);

        if ($url === '' || $token === '') {
            throw new RuntimeException('AYAM_BRIDGE_URL atau AYAM_BRIDGE_TOKEN belum dikonfigurasi.');
        }

        $response = Http::withToken($token)
            ->acceptJson()
            ->asJson()
            ->timeout($timeout)
            ->post($url, [
                'sql' => $sql,
                'params' => array_values($params),
                'mode' => $mode,
            ]);

        if (!$response->successful() || !($response->json('ok'))) {
            $msg = $response->json('error') ?? $response->body();
            throw new RuntimeException("AyamBridge HTTP {$response->status()}: {$msg}");
        }

        return $response->json();
    }

    public function getOutlets(bool $onlyActive = false): array
    {
        $sql = $onlyActive
            ? 'SELECT * FROM `outlet` WHERE `aktif` = 1 ORDER BY `nama` ASC'
            : 'SELECT * FROM `outlet` ORDER BY `aktif` DESC, `nama` ASC';

        return $this->select($sql);
    }

    public function getOutlet(string $id): ?array
    {
        return $this->selectOne('SELECT * FROM `outlet` WHERE `id` = ? LIMIT 1', [$id]);
    }

    public function getProducts(bool $onlyActive = false): array
    {
        $sql = $onlyActive
            ? 'SELECT * FROM `produk` WHERE `aktif` = 1 ORDER BY `urutan` ASC, `nama` ASC'
            : 'SELECT * FROM `produk` ORDER BY `urutan` ASC, `nama` ASC';

        return $this->select($sql);
    }

    public function getLaporanSummary(string $startDate, string $endDate, ?string $outletId = null): array
    {
        $params = [$startDate, $endDate];
        $outletFilterPesanan = '';
        $outletFilterOther = '';

        if ($outletId !== null && $outletId !== '') {
            $outletFilterPesanan = ' AND `p`.`outlet_id` = ?';
            $outletFilterOther = ' AND `outlet_id` = ?';
            $params[] = $outletId;
        }

        $salesRow = $this->selectOne("
            SELECT
                COUNT(*) AS jumlah_transaksi,
                COALESCE(SUM(`p`.`total`), 0) AS omzet,
                COALESCE(SUM(CASE WHEN LOWER(`p`.`metode`) = 'tunai' THEN `p`.`total` ELSE 0 END), 0) AS tunai,
                COALESCE(SUM(CASE WHEN LOWER(`p`.`metode`) = 'qris' THEN `p`.`total` ELSE 0 END), 0) AS qris,
                COALESCE(SUM(CASE WHEN LOWER(`p`.`metode`) = 'transfer' THEN `p`.`total` ELSE 0 END), 0) AS transfer
            FROM `pesanan` `p`
            WHERE `p`.`status` = 'selesai'
              AND `p`.`tanggal` BETWEEN ? AND ?
              {$outletFilterPesanan}
        ", $params) ?? [];

        $hppRow = $this->selectOne("
            SELECT COALESCE(SUM(`ip`.`qty` * COALESCE(`pr`.`hpp`, 0)), 0) AS total_hpp
            FROM `item_pesanan` `ip`
            INNER JOIN `pesanan` `p` ON `p`.`id` = `ip`.`pesanan_id`
            LEFT JOIN `produk` `pr` ON `pr`.`id` = `ip`.`produk_id`
            WHERE `p`.`status` = 'selesai'
              AND `p`.`tanggal` BETWEEN ? AND ?
              {$outletFilterPesanan}
        ", $params) ?? [];

        $expRow = $this->selectOne("
            SELECT
                COALESCE(SUM(CASE WHEN `kategori` != 'Kerugian Produk Sisa' THEN `nominal` ELSE 0 END), 0) AS pengeluaran_toko,
                COALESCE(SUM(CASE WHEN `kategori` = 'Kerugian Produk Sisa' THEN `nominal` ELSE 0 END), 0) AS kerugian_produk_sisa,
                COALESCE(SUM(CASE WHEN LOWER(`metode`) = 'tunai' AND `kategori` != 'Kerugian Produk Sisa' THEN `nominal` ELSE 0 END), 0) AS pengeluaran_tunai
            FROM `pengeluaran`
            WHERE `tanggal` BETWEEN ? AND ?
              {$outletFilterOther}
        ", $params) ?? [];

        $uangAwalList = $this->select("
            SELECT `ua`.*, `o`.`nama` AS `outlet_nama`
            FROM `uang_awal` `ua`
            LEFT JOIN `outlet` `o` ON `o`.`id` = `ua`.`outlet_id`
            WHERE `ua`.`tanggal` BETWEEN ? AND ?
              " . ($outletId ? 'AND `ua`.`outlet_id` = ?' : '') . "
            ORDER BY `ua`.`tanggal` DESC, `ua`.`buka_pada` DESC
        ", $params);

        $totalKasAwal = array_reduce($uangAwalList, fn (int $carry, array $r) => $carry + (int) ($r['kas_awal'] ?? 0), 0);

        $topMenus = $this->select("
            SELECT
                `ip`.`nama_produk`,
                SUM(`ip`.`qty`) AS total_qty,
                SUM(`ip`.`subtotal`) AS total_omzet
            FROM `item_pesanan` `ip`
            INNER JOIN `pesanan` `p` ON `p`.`id` = `ip`.`pesanan_id`
            WHERE `p`.`status` = 'selesai'
              AND `p`.`tanggal` BETWEEN ? AND ?
              {$outletFilterPesanan}
            GROUP BY `ip`.`nama_produk`
            ORDER BY total_qty DESC
            LIMIT 10
        ", $params);

        $performaCabang = $this->select("
            SELECT
                COALESCE(`o`.`nama`, `p`.`outlet_id`, 'Tanpa Cabang') AS cabang_nama,
                COUNT(*) AS transaksi,
                COALESCE(SUM(`p`.`total`), 0) AS omzet,
                COALESCE(SUM(CASE WHEN LOWER(`p`.`metode`) = 'tunai' THEN `p`.`total` ELSE 0 END), 0) AS tunai,
                COALESCE(SUM(CASE WHEN LOWER(`p`.`metode`) = 'qris' THEN `p`.`total` ELSE 0 END), 0) AS qris,
                COALESCE(SUM(CASE WHEN LOWER(`p`.`metode`) = 'transfer' THEN `p`.`total` ELSE 0 END), 0) AS transfer
            FROM `pesanan` `p`
            LEFT JOIN `outlet` `o` ON `o`.`id` = `p`.`outlet_id`
            WHERE `p`.`status` = 'selesai'
              AND `p`.`tanggal` BETWEEN ? AND ?
              {$outletFilterPesanan}
            GROUP BY `p`.`outlet_id`, `o`.`nama`
            ORDER BY omzet DESC
        ", $params);

        $omzet = (int) ($salesRow['omzet'] ?? 0);
        $tunai = (int) ($salesRow['tunai'] ?? 0);
        $qris = (int) ($salesRow['qris'] ?? 0);
        $transfer = (int) ($salesRow['transfer'] ?? 0);
        $totalHpp = (int) ($hppRow['total_hpp'] ?? 0);
        $pengeluaranToko = (int) ($expRow['pengeluaran_toko'] ?? 0);
        $kerugianSisa = (int) ($expRow['kerugian_produk_sisa'] ?? 0);
        $pengeluaranTunai = (int) ($expRow['pengeluaran_tunai'] ?? 0);

        $keuntunganBersih = $omzet - $totalHpp - $pengeluaranToko - $kerugianSisa;
        $uangFisikLaci = $totalKasAwal + $tunai - $pengeluaranTunai;

        return [
            'jumlah_transaksi' => (int) ($salesRow['jumlah_transaksi'] ?? 0),
            'omzet' => $omzet,
            'tunai' => $tunai,
            'qris' => $qris,
            'transfer' => $transfer,
            'total_hpp' => $totalHpp,
            'pengeluaran_toko' => $pengeluaranToko,
            'kerugian_produk_sisa' => $kerugianSisa,
            'keuntungan_bersih' => $keuntunganBersih,
            'total_kas_awal' => $totalKasAwal,
            'pengeluaran_tunai' => $pengeluaranTunai,
            'uang_fisik_laci' => $uangFisikLaci,
            'uang_awal_list' => $uangAwalList,
            'top_menus' => $topMenus,
            'performa_cabang' => $performaCabang,
        ];
    }
}
