<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\PricePhase;
use App\Models\TicketCategory;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class PbrcDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            $this->command?->warn('PBRC sample events are only seeded in the local environment.');

            return;
        }
        $samples = [
            ['Jayapura City Run', 'pbrc-jayapura-city-run', 'Jayapura', '2027-01-24 05:30:00', ['5K' => 150000, '10K' => 250000]],
            ['PBRC Sentani Sunrise Run', 'pbrc-sentani-sunrise-run', 'Sentani', '2027-02-21 05:30:00', ['5K' => 150000, '10K' => 250000]],
            ['PBRC Papua Half Marathon', 'pbrc-papua-half-marathon', 'Jayapura', '2027-03-21 05:00:00', ['10K' => 250000, '21K' => 400000]],
            ['PBRC Coastal Marathon', 'pbrc-coastal-marathon', 'Biak', '2027-04-18 04:30:00', ['21K' => 400000, '42K' => 600000]],
        ];
        foreach ($samples as [$name,$slug,$city,$eventDate,$distances]) {
            $event = Event::updateOrCreate(['slug' => $slug], [
                'name' => $name,
                'event_at' => CarbonImmutable::parse($eventDate, 'Asia/Jayapura'),
                'city' => $city,
                'province' => 'Papua',
                'description' => 'Event contoh untuk pratinjau desain. Informasi final akan diumumkan PBRC.',
                'route_image' => 'https://images.hostinger.com/934763cd-1bb5-4127-828f-2e656810a2e7/7b061e7d-7199-4777-a3a2-366b6718af2f.png',
                'status' => 'published',
                'is_demo' => true,
                'registration_opens_at' => null,
                'registration_closes_at' => null,
                'rpc_info' => 'Rute, titik start/finish, water station, cut-off time, dan jadwal pengambilan race pack menunggu konfirmasi resmi.',
            ]);
            foreach ($distances as $distance => $normalPrice) {
                $category = TicketCategory::firstOrCreate(['event_id' => $event->id, 'name' => $distance], [
                    'bib_prefix' => $distance,
                    'quota' => 500,
                    'reserved_count' => 0,
                    'sold_count' => 0,
                    'min_age' => match ($distance) {
                        '5K' => 10,'10K' => 15,'21K' => 16,default => 18
                    },
                ]);
                PricePhase::firstOrCreate(['category_id' => $category->id, 'phase' => 'early_bird'], [
                    'price' => max(0, $normalPrice - 50000), 'service_fee' => 0, 'phase_quota' => 100, 'used_count' => 0,
                    'starts_at' => null, 'ends_at' => null,
                ]);
                PricePhase::firstOrCreate(['category_id' => $category->id, 'phase' => 'normal'], [
                    'price' => $normalPrice, 'service_fee' => 0, 'phase_quota' => null, 'used_count' => 0,
                    'starts_at' => null, 'ends_at' => null,
                ]);
            }
        }
    }
}
