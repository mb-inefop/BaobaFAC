<?php

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Produtos;
use App\Models\UnidadeMedida;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Produtos>
 */
class ProdutosFactory extends Factory
{
    protected $model = Produtos::class;

    public function definition(): array
    {
        $precoCompra = fake()->numberBetween(1000, 200000);

        return [
            'nome' => fake()->unique()->words(3, true),
            'descrição' => fake()->sentence(),
            'marca' => fake()->company(),
            'codigo_produto' => fake()->unique()->bothify('PROD-????-####'),
            'codigo_barra' => fake()->unique()->numerify('#############'),
            'preço_compra' => number_format($precoCompra, 2, '.', ''),
            'preço_venda' => number_format($precoCompra + fake()->numberBetween(100, 50000), 2, '.', ''),
            'id_categoria' => Categoria::factory(),
            'IVA' => '14.00',
            'id_unidade' => UnidadeMedida::factory(),
            'estado' => 'activo',
        ];
    }
}
