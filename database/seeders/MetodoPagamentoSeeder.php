<?php

namespace Database\Seeders;

use App\Models\MetodoPagamento;
use Illuminate\Database\Seeder;

class MetodoPagamentoSeeder extends Seeder
{
    public function run(): void
    {
        MetodoPagamento::firstOrCreate(
            ['codigo' => 'dinheiro'],
            ['nome' => 'Dinheiro', 'estado' => 'activo']
        );

        MetodoPagamento::firstOrCreate(
            ['codigo' => 'electronico'],
            ['nome' => 'Electrónico', 'estado' => 'activo']
        );
    }
}
