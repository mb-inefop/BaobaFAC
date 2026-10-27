<?php

namespace Database\Seeders;

use App\Models\Stock;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!Stock::where('produto_id', 1)->exists()) {
            Stock::create([
                'produto_id' => 1,
                'quantidade' => 25,
                'quantidade_minima' => 5,
            ]);
        }

        if (!Stock::where('produto_id', 2)->exists()) {
            Stock::create([
                'produto_id' => 2,
                'quantidade' => 12,
                'quantidade_minima' => 3,
            ]);
        }

        if (!Stock::where('produto_id', 3)->exists()) {
            Stock::create([
                'produto_id' => 3,
                'quantidade' => 8,
                'quantidade_minima' => 2,
            ]);
        }

        if (!Stock::where('produto_id', 4)->exists()) {
            Stock::create([
                'produto_id' => 4,
                'quantidade' => 6,
                'quantidade_minima' => 2,
            ]);
        }

        if (!Stock::where('produto_id', 5)->exists()) {
            Stock::create([
                'produto_id' => 5,
                'quantidade' => 5,
                'quantidade_minima' => 2,
            ]);
        }

        if (!Stock::where('produto_id', 6)->exists()) {
            Stock::create([
                'produto_id' => 6,
                'quantidade' => 10,
                'quantidade_minima' => 3,
            ]);
        }
    }
}
