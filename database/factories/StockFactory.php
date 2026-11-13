<?php

namespace Database\Factories;

use App\Models\Produtos;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Stock>
 */
class StockFactory extends Factory
{
    protected $model = Stock::class;

    public function definition(): array
    {
        return [
            'produto_id' => Produtos::factory(),
            'quantidade' => fake()->numberBetween(20, 500),
            'quantidade_minima' => 10,
        ];
    }
}
