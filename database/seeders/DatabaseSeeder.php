<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

      $this->call([
            EmpresaSeeder::class,
            UserSeeder::class,
            UnidadeMedidaSeeder::class,
            CategoriaSeeder::class,
            ProdutoSeeder::class,
            StockSeeder::class,
            MetodoPagamentoSeeder::class,
        ]);
    }
}
