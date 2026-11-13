<?php

namespace Database\Factories;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Empresa>
 */
class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    public function definition(): array
    {
        return [
            'nome' => fake()->company(),
            'nif' => fake()->unique()->numerify('############'),
            'endereco' => fake()->address(),
            'email' => fake()->companyEmail(),
            'telefone' => fake()->numerify('9########'),
            'logo' => null,
        ];
    }
}
