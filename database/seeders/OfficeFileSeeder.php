<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\OfficeFolder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OfficeFileSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Admin::first();

        $folders = [
            ['name' => 'SOP Perusahaan', 'division' => 'SOP', 'description' => 'Standar Operasional Prosedur seluruh divisi & outlet'],
            ['name' => 'Laporan Keuangan', 'division' => 'Keuangan', 'description' => 'Rekap omzet, neraca, pajak, dan audit bulanan'],
            ['name' => 'Dokumen HRD & SDM', 'division' => 'HRD', 'description' => 'Kontrak kerja, kebijakan cuti, dan evaluasi karyawan'],
            ['name' => 'Legal & Perizinan', 'division' => 'Legal', 'description' => 'Akta perusahaan, NIB, BPOM, dan sertifikat halal'],
            ['name' => 'Aset Desain & Brand', 'division' => 'Aset Desain', 'description' => 'Logo resmi, template sosmed, dan materi promosi'],
        ];

        foreach ($folders as $f) {
            OfficeFolder::updateOrCreate(
                ['slug' => Str::slug($f['name']), 'parent_id' => null],
                [
                    'name' => $f['name'],
                    'division' => $f['division'],
                    'description' => $f['description'],
                    'created_by' => $admin?->id,
                ]
            );
        }
    }
}
