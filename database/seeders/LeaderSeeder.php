<?php

namespace Database\Seeders;

use App\Models\Leader;
use Illuminate\Database\Seeder;

class LeaderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $leaders = [
            [
                'name' => 'Dr. H. Dian Rachmat Yanuar, M.Si.',
                'position' => 'bupati',
                'short_name' => 'Dian',
                'hierarchy_level' => 1,
            ],
            [
                'name' => 'Hj. Tuti Andriani, S.H., M.Kn.',
                'position' => 'wakil bupati',
                'short_name' => 'Tuti',
                'hierarchy_level' => 2,
            ],
            [
                'name' => 'H. Uu Kusmana, S.Sos., M.Si.',
                'position' => 'sekda',
                'short_name' => 'Uu',
                'hierarchy_level' => 3,
            ],
        ];

        foreach ($leaders as $leader) {
            Leader::firstOrCreate(['position' => $leader['position']], $leader);
        }
    }
}
