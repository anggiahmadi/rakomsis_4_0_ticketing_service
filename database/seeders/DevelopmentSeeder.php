<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;

class DevelopmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('problems')->insert([
            [
                'tenant_id' => 1,
                'parent_id' => null,
                'division_id' => 1,
                'division_name' => 'Bangunan',
                'code' => '1',
                'name' => 'Bangunan Dinding/Plafond/Lantai/Pintu Rusak/Retak',
            ],
            [
                'tenant_id' => 1,
                'parent_id' => null,
                'division_id' => 1,
                'division_name' => 'Bangunan',
                'code' => '2',
                'name' => 'Keran/Urinoir/Saluran Rusak atau Mampet',
            ],
            [
                'tenant_id' => 1,
                'parent_id' => null,
                'division_id' => 1,
                'division_name' => 'Bangunan',
                'code' => '3',
                'name' => 'Atap/Genteng Bocor/Rusak',
            ],
            [
                'tenant_id' => 1,
                'parent_id' => null,
                'division_id' => 1,
                'division_name' => 'Bangunan',
                'code' => '4',
                'name' => 'Cat/dinding kusam',
            ],
            [
                'tenant_id' => 1,
                'parent_id' => null,
                'division_id' => 1,
                'division_name' => 'Bangunan',
                'code' => '5',
                'name' => 'Kerusakan Lainnya',
            ]
        ]);
    }
}
