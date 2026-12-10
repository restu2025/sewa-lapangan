<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoBookingSeeder extends Seeder
{
    public function run(): void
    {
        if (Booking::where('code', 'like', 'DM-%')->exists()) {
            return;
        }

        $names = ['Budi Santoso', 'Siti Aminah', 'Dewi Lestari', 'Rizky Pratama'];

        $users = collect($names)->map(function ($name, $i) {
            return User::firstOrCreate(
                ['email' => 'demo' . ($i + 1) . '@sewalapangan.test'],
                ['name' => $name, 'password' => Hash::make('demo12345')]
            );
        })->values();

        $courts = Court::all();
        $plans = [[9, 11], [13, 14], [16, 18], [19, 21]];

        foreach (range(6, 1) as $daysAgo) {
            $date = today()->subDays($daysAgo);

            foreach ($courts as $ci => $court) {
                foreach ($plans as $pi => [$start, $end]) {
                    if (($daysAgo + $ci + $pi) % 3 === 0) {
                        continue;
                    }

                    $end = min($end, $court->close_hour);

                    if ($start < $court->open_hour || $end <= $start) {
                        continue;
                    }

                    Booking::create([
                        'code' => 'DM-' . $date->format('md') . '-' . $court->id . '-' . $pi,
                        'user_id' => $users[($daysAgo + $ci + $pi) % $users->count()]->id,
                        'court_id' => $court->id,
                        'play_date' => $date->toDateString(),
                        'start_hour' => $start,
                        'end_hour' => $end,
                        'total_price' => $court->priceForRange($start, $end),
                        'status' => 'selesai',
                    ]);
                }
            }
        }
    }
}