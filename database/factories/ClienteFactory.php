<?php

namespace Database\Factories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Cliente>
 */
class ClienteFactory extends Factory
{
    protected $model = Cliente::class;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'nif' => fake()->unique()->numerify('############'),
            'telefone' => fake()->numerify('9########'),
            'email' => fake()->unique()->safeEmail(),
            'Localização' => fake()->city(),
            'tipo' => fake()->randomElement(['particular', 'empresa']),
            'estado' => 'Activo',
        ];
    }
}
