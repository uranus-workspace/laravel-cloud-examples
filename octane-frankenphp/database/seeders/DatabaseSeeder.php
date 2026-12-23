<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (range(1, 20) as $i) {
            Product::updateOrCreate(
                ['name' => sprintf('Product %02d', $i)],
                ['price_cents' => 990 + $i * 100],
            );
        }
    }
}
