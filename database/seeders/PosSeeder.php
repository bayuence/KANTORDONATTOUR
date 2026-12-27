<?php

namespace Database\Seeders;

use App\Models\PosDailySale;
use App\Models\PosOutlet;
use App\Models\PosTopProduct;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PosSeeder extends Seeder
{
    public function run(): void
    {
        $outlets = [
            [
                'code' => 'DNT-BDG-01',
                'name' => 'Donattour Flagship Bandung',
                'city' => 'Bandung',
                'address' => 'Jl. Riau No. 45, Bandung',
                'daily_target' => 12000000,
                'monthly_target' => 360000000,
            ],
            [
                'code' => 'DNT-JKT-01',
                'name' => 'Donattour Kemang Jakarta',
                'city' => 'Jakarta Selatan',
                'address' => 'Jl. Kemang Raya No. 18, Jakarta Selatan',
                'daily_target' => 15000000,
                'monthly_target' => 450000000,
            ],
            [
                'code' => 'DNT-SBY-01',
                'name' => 'Donattour Gubeng Surabaya',
                'city' => 'Surabaya',
                'address' => 'Jl. Sumatera No. 72, Surabaya',
                'daily_target' => 10000000,
                'monthly_target' => 300000000,
            ],
        ];

        $outletModels = [];
        foreach ($outlets as $data) {
            $outletModels[] = PosOutlet::updateOrCreate(['code' => $data['code']], $data);
        }

        // Seed 14 days of daily sales for immediate executive chart & evaluation
        for ($d = 13; $d >= 0; $d--) {
            $date = Carbon::today()->subDays($d)->format('Y-m-d');
            foreach ($outletModels as $idx => $outlet) {
                $base = $outlet->daily_target * (0.82 + (($d + $idx) % 5) * 0.08);
                $tx = (int) round($base / 65000);
                $cash = round($base * 0.35, 2);
                $nonCash = round($base - $cash, 2);

                PosDailySale::updateOrCreate(
                    ['pos_outlet_id' => $outlet->id, 'sale_date' => $date],
                    [
                        'gross_revenue' => round($base * 1.05, 2),
                        'net_revenue' => round($base, 2),
                        'transaction_count' => $tx,
                        'average_basket' => $tx > 0 ? round($base / $tx, 2) : 0,
                        'cash_total' => $cash,
                        'non_cash_total' => $nonCash,
                        'source' => 'seed',
                    ]
                );
            }
        }

        $period = Carbon::today()->format('Y-m');
        $topProducts = [
            ['product_name' => 'Donat Kampung Klasik (Box 6)', 'category' => 'Signature Box', 'qty_sold' => 1240, 'revenue' => 68200000],
            ['product_name' => 'Donat Matcha Almond Glaze', 'category' => 'Premium', 'qty_sold' => 980, 'revenue' => 14700000],
            ['product_name' => 'Kopi Susu Gula Aren Donattour', 'category' => 'Beverage', 'qty_sold' => 1560, 'revenue' => 34320000],
            ['product_name' => 'Bomboloni Cokelat Belgia', 'category' => 'Bomboloni', 'qty_sold' => 870, 'revenue' => 15660000],
            ['product_name' => 'Paket Hampers Donattour 12pcs', 'category' => 'Hampers', 'qty_sold' => 410, 'revenue' => 49200000],
        ];

        foreach ($topProducts as $item) {
            PosTopProduct::updateOrCreate(
                ['period_month' => $period, 'product_name' => $item['product_name']],
                [
                    'pos_outlet_id' => null,
                    'category' => $item['category'],
                    'qty_sold' => $item['qty_sold'],
                    'revenue' => $item['revenue'],
                ]
            );
        }
    }
}
