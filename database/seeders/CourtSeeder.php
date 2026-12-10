<?php

namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;

class CourtSeeder extends Seeder
{
    public function run(): void
    {
        $courts = [
            [
                'name' => 'Lapangan A',
                'sport' => 'futsal',
                'surface' => 'Vinyl',
                'price_per_hour' => 100000,
                'description' => 'Futsal indoor dengan lantai vinyl standar turnamen.',
            ],
            [
                'name' => 'Lapangan B',
                'sport' => 'badminton',
                'surface' => 'Synthetic',
                'price_per_hour' => 60000,
                'description' => 'Lapangan badminton dengan lantai synthetic dan pencahayaan merata.',
            ],
            [
                'name' => 'Lapangan C',
                'sport' => 'minisoccer',
                'surface' => 'Grass',
                'price_per_hour' => 150000,
                'description' => 'Mini soccer rumput sintetis untuk tim hingga 7 orang.',
            ],
            [
                'name' => 'Lapangan D',
                'sport' => 'basket',
                'surface' => 'Indoor',
                'price_per_hour' => 120000,
                'description' => 'Lapangan basket indoor dengan ring standar.',
            ],
        ];

        foreach ($courts as $court) {
            Court::updateOrCreate(['name' => $court['name']], $court);
        }
    }
}