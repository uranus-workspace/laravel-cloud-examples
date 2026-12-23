<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            ['Laravel meetup', 'Curitiba', 'America/Sao_Paulo', '2027-01-14 22:00:00'],
            ['Deploy day', 'Lisbon', 'Europe/Lisbon', '2027-01-21 09:30:00'],
            ['Office hours', 'Austin', 'America/Chicago', '2027-02-02 00:30:00'],
        ];

        foreach ($events as [$title, $city, $timezone, $startsAt]) {
            Event::updateOrCreate(
                ['title' => $title],
                ['city' => $city, 'timezone' => $timezone, 'starts_at' => $startsAt],
            );
        }
    }
}
