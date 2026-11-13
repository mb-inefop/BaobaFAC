<?php

namespace Database\Factories;

use App\Models\MetodoPagamento;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MetodoPagamento>
 */
class MetodoPagamentoFactory extends Factory
{
    protected $model = MetodoPagamento::class;

    public function definition(): array
    {
        return [
            'nome' => ucfirst(fake()->unique()->word()),
            'codigo' => fake()->unique()->bothify('pay-####-??'),
            'estado' => 'activo',
        ];
    }
}
