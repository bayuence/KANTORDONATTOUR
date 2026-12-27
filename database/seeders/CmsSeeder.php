<?php

namespace Database\Seeders;

use App\Models\CmsAnnouncement;
use App\Models\CmsCompanyProfile;
use App\Models\CmsOutlet;
use App\Models\CmsProduct;
use App\Models\CmsPromo;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class CmsSeeder extends Seeder
{
    public function run(): void
    {
        CmsCompanyProfile::updateOrCreate(
            ['id' => 1],
            [
                'company_name' => 'Donattour Indonesia',
                'tagline' => 'Artisan Donuts & Specialty Coffee Since 2020',
                'about' => 'Donattour adalah jaringan gerai donat artisan dan kopi spesialti yang menghadirkan cita rasa premium dengan bahan-bahan lokal pilihan.',
                'vision' => 'Menjadi brand donat artisan nomor satu di Indonesia yang dicintai setiap keluarga.',
                'mission' => 'Menghadirkan produk segar setiap hari dengan pelayanan hangat dan standar kualitas tertinggi.',
                'email' => 'halo@donattour.com',
                'phone' => '022-4201234',
                'whatsapp' => '6281234567890',
                'address' => 'Jl. Riau No. 45, Kota Bandung, Jawa Barat',
                'instagram' => '@donattour.id',
                'tiktok' => '@donattour.official',
                'website_url' => 'https://donattour.com',
                'is_maintenance' => false,
            ]
        );

        $products = [
            ['name' => 'Donat Kampung Klasik (Box 6)', 'slug' => 'donat-kampung-klasik-box-6', 'category' => 'Signature Box', 'description' => '6 pcs donat kentang lembut tabur gula halus klasik.', 'price' => 55000, 'is_featured' => true, 'sort_order' => 1],
            ['name' => 'Bomboloni Cokelat Belgia', 'slug' => 'bomboloni-cokelat-belgia', 'category' => 'Bomboloni', 'description' => 'Isian krim cokelat Belgia lumer di setiap gigitan.', 'price' => 18000, 'is_featured' => true, 'sort_order' => 2],
            ['name' => 'Donat Matcha Almond', 'slug' => 'donat-matcha-almond', 'category' => 'Premium', 'description' => 'Glaze matcha Uji Jepang dengan taburan almond panggang.', 'price' => 15000, 'is_featured' => true, 'sort_order' => 3],
            ['name' => 'Kopi Susu Gula Aren', 'slug' => 'kopi-susu-gula-aren', 'category' => 'Beverage', 'description' => 'Espresso arabika house blend berpadu susu segar dan gula aren.', 'price' => 22000, 'is_featured' => false, 'sort_order' => 4],
        ];
        foreach ($products as $p) {
            CmsProduct::updateOrCreate(['slug' => $p['slug']], $p);
        }

        $outlets = [
            ['name' => 'Donattour Flagship Bandung', 'slug' => 'bandung-riau', 'city' => 'Bandung', 'address' => 'Jl. Riau No. 45, Bandung', 'phone' => '022-4201234', 'operating_hours' => '07:00 - 22:00 WIB'],
            ['name' => 'Donattour Kemang Jakarta', 'slug' => 'jakarta-kemang', 'city' => 'Jakarta Selatan', 'address' => 'Jl. Kemang Raya No. 18, Jakarta Selatan', 'phone' => '021-7198822', 'operating_hours' => '08:00 - 22:00 WIB'],
            ['name' => 'Donattour Gubeng Surabaya', 'slug' => 'surabaya-gubeng', 'city' => 'Surabaya', 'address' => 'Jl. Sumatera No. 72, Surabaya', 'phone' => '031-5034411', 'operating_hours' => '08:00 - 21:30 WIB'],
        ];
        foreach ($outlets as $o) {
            CmsOutlet::updateOrCreate(['slug' => $o['slug']], $o);
        }

        CmsPromo::updateOrCreate(
            ['code' => 'DONATWEEKEND'],
            [
                'title' => 'Promo Weekend Box Hemat 20%',
                'description' => 'Nikmati diskon 20% setiap pembelian Paket Box 12 pcs di akhir pekan.',
                'discount_label' => '20% OFF',
                'start_date' => Carbon::today()->startOfMonth(),
                'end_date' => Carbon::today()->endOfMonth(),
                'is_active' => true,
            ]
        );

        CmsAnnouncement::updateOrCreate(
            ['title' => 'Pembukaan Cabang Baru Donattour Surabaya'],
            [
                'content' => 'Kini Donattour hadir lebih dekat di Jl. Sumatera No. 72 Surabaya dengan promo spesial Grand Opening!',
                'type' => 'info',
                'published_at' => Carbon::now()->subDays(2),
                'is_active' => true,
            ]
        );
    }
}
