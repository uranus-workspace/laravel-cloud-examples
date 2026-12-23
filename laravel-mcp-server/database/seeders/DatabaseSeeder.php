<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(['email' => 'support@example.com'], [
            'name' => 'Support',
            'password' => Hash::make(Str::random(32)),
        ]);

        $customers = collect([
            ['Ana Souza', 'ana@example.com'],
            ['Ben Carter', 'ben@example.com'],
            ['Chloé Martin', 'chloe@example.com'],
        ])->map(fn ($c) => Customer::firstOrCreate(['email' => $c[1]], ['name' => $c[0]]));

        $statuses = ['paid', 'shipped', 'delivered'];

        foreach (range(1, 12) as $i) {
            $customers[$i % 3]->orders()->firstOrCreate(['number' => 'A-'.(1000 + $i)], [
                'status' => $statuses[$i % 3],
                'total_cents' => 1500 + $i * 735,
                'currency' => 'USD',
                'placed_at' => now()->subDays(13 - $i)->startOfHour(),
            ]);
        }
    }
}
