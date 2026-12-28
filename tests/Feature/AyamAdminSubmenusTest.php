<?php

namespace Tests\Feature;

use App\Models\Admin;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AyamAdminSubmenusTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = Admin::where('name', 'ence')->firstOrFail();

        Http::fake([
            'ayamgoreng.donattour.com/api/kasir-bridge/query.php' => function (Request $request) {
                $sql = strtoupper((string) ($request['sql'] ?? ''));
                $mode = (string) ($request['mode'] ?? 'select');

                if ($mode === 'execute') {
                    return Http::response(['ok' => true, 'affectedRows' => 1], 200);
                }

                if (str_contains($sql, 'FROM `OUTLET`') && !str_contains($sql, 'PESANAN')) {
                    return Http::response([
                        'ok' => true,
                        'rows' => [[
                            'id' => 'out-1',
                            'kode' => 'LODAN',
                            'nama' => 'Ayam Goreng Mitarasa - Lodan',
                            'alamat' => 'Jl. Lodan',
                            'telepon' => '08123456789',
                            'catatan_struk' => 'Terima kasih!',
                            'aktif' => 1,
                            'qris_payload' => '000201',
                            'qris_merchant_name' => 'MITARASA',
                            'qris_merchant_city' => 'SURABAYA',
                            'qris_image' => '',
                        ]],
                    ], 200);
                }

                if (str_contains($sql, 'FROM `PRODUK`')) {
                    return Http::response([
                        'ok' => true,
                        'rows' => [[
                            'id' => 'prod-1',
                            'nama' => 'Paket Ayam Goreng Bawang Putih',
                            'paket' => 'Reguler',
                            'varian' => 'Original',
                            'kategori' => 'Ayam',
                            'harga' => 25000,
                            'hpp' => 12000,
                            'aktif' => 1,
                            'urutan' => 1,
                        ]],
                    ], 200);
                }

                if (str_contains($sql, 'JUMLAH_TRANSAKSI')) {
                    return Http::response([
                        'ok' => true,
                        'rows' => [[
                            'jumlah_transaksi' => 2,
                            'omzet' => 50000,
                            'tunai' => 25000,
                            'qris' => 25000,
                            'transfer' => 0,
                        ]],
                    ], 200);
                }

                if (str_contains($sql, 'TOTAL_HPP')) {
                    return Http::response([
                        'ok' => true,
                        'rows' => [['total_hpp' => 24000]],
                    ], 200);
                }

                if (str_contains($sql, 'PENGELUARAN_TOKO')) {
                    return Http::response([
                        'ok' => true,
                        'rows' => [[
                            'pengeluaran_toko' => 5000,
                            'kerugian_produk_sisa' => 3000,
                            'pengeluaran_tunai' => 5000,
                        ]],
                    ], 200);
                }

                return Http::response(['ok' => true, 'rows' => []], 200);
            },
        ]);
    }

    public function test_all_8_ayam_admin_submenus_render_successfully(): void
    {
        $routes = [
            '/kantor/ayam/laporan' => 'Laporan Keuangan & Operasional',
            '/kantor/ayam/transaksi' => 'Riwayat & Audit Transaksi',
            '/kantor/ayam/pengeluaran' => 'Pengeluaran & Kerugian Produk',
            '/kantor/ayam/katalog-menu' => 'Katalog Menu & Kategori',
            '/kantor/ayam/lokasi-cabang' => 'Lokasi & Cabang Toko',
            '/kantor/ayam/harga-toko' => 'Atur Menu & Harga per Toko',
            '/kantor/ayam/metode-pembayaran' => 'Atur Metode Pembayaran',
            '/kantor/ayam/format-struk' => 'Format Catatan Struk',
        ];

        foreach ($routes as $url => $heading) {
            $this->actingAs($this->admin)
                ->get($url)
                ->assertOk()
                ->assertSee($heading);
        }

        // Verify Keuntungan Bersih = 50.000 - 24.000 - 5.000 - 3.000 = 18.000
        $this->actingAs($this->admin)
            ->get('/kantor/ayam/laporan')
            ->assertOk()
            ->assertSee('Rp 18.000');
    }

    public function test_ayam_admin_bridge_write_actions_execute_sql(): void
    {
        $this->actingAs($this->admin)->post('/kantor/ayam/pengeluaran', [
            'outlet_id' => 'out-1',
            'tanggal' => '2026-12-29',
            'kategori' => 'Operasional Toko',
            'kasir_nama' => 'ence',
            'nominal' => 15000,
            'metode' => 'tunai',
            'keterangan' => 'Beli es batu',
        ])->assertRedirect();

        $this->actingAs($this->admin)->post('/kantor/ayam/katalog-menu', [
            'nama' => 'Es Teh Manis',
            'kategori' => 'Minuman',
            'harga' => 5000,
            'hpp' => 1500,
            'aktif' => 1,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post('/kantor/ayam/lokasi-cabang', [
            'kode' => 'SBY2',
            'nama' => 'Cabang Baru',
            'aktif' => 1,
        ])->assertRedirect();

        $this->actingAs($this->admin)->post('/kantor/ayam/harga-toko', [
            'outlet_id' => 'out-1',
            'prices' => [
                'prod-1' => ['harga' => 27000, 'aktif' => 1],
            ],
        ])->assertRedirect();

        $this->actingAs($this->admin)->put('/kantor/ayam/metode-pembayaran/out-1', [
            'qris_merchant_name' => 'MITARASA',
            'qris_merchant_city' => 'SURABAYA',
            'qris_payload' => '000201',
        ])->assertRedirect();

        $this->actingAs($this->admin)->put('/kantor/ayam/format-struk/out-1', [
            'catatan_struk' => 'Terima kasih sudah mampir!',
        ])->assertRedirect();

        $this->actingAs($this->admin)->put('/kantor/ayam/transaksi/trx-1', [
            'status' => 'selesai',
            'metode' => 'qris',
            'catatan' => 'Audit OK',
            'items' => [
                ['id' => 'it-1', 'qty' => 2, 'harga_satuan' => 25000],
            ],
        ])->assertRedirect();

        $this->actingAs($this->admin)->delete('/kantor/ayam/transaksi/trx-1')->assertRedirect();

        Http::assertSent(function (Request $request) {
            return $request->hasHeader('Authorization', 'Bearer donattour-kasir-2026-rahasia')
                && $request['mode'] === 'execute';
        });
    }
}
