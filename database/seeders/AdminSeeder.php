<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $default = config('kantordonattour.default_admin');

        Admin::updateOrCreate(
            ['name' => $default['name']],
            [
                'dob' => $default['dob'],
                'role' => 'admin',
                'division_name' => $default['division'],
                'is_active' => true,
            ]
        );
    }
}
