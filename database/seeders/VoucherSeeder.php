<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('m_vouchers')->insert([
            [
                'code'            => 'DISC50K',
                'discount_amount' => 50000,
                'points_required' => 100,
                'is_active'       => true,
                'created_at'      => now(),
                'updated_at'      => now(),
            ],
            [
                'code'            => 'DISC100K',
                'discount_amount' => 100000,
                'points_required' => 200,
                'is_active'       => true,
                'created_at'      => now(),
                'updated_at'      => now(),
            ],
        ]);
    }
}