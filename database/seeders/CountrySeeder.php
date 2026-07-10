<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CountrySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('m_countries')->insert([
            [
                'code'            => 'SGD',
                'name'            => 'Singapore',
                'required_fields' => json_encode([]),
                'admin_fee'       => 15000,
                'is_active'       => true,
                'created_at'      => now(),
                'updated_at'      => now(),
            ],
            [
                'code'            => 'AUD',
                'name'            => 'Australia',
                'required_fields' => json_encode([
                    ['field' => 'domicile_address', 'required' => true, 'type' => 'string'],
                ]),
                'admin_fee'       => 20000,
                'is_active'       => true,
                'created_at'      => now(),
                'updated_at'      => now(),
            ],
            [
                'code'            => 'MYR',
                'name'            => 'Malaysia',
                'required_fields' => json_encode([]),
                'admin_fee'       => 10000,
                'is_active'       => true,
                'created_at'      => now(),
                'updated_at'      => now(),
            ],
        ]);
    }
}