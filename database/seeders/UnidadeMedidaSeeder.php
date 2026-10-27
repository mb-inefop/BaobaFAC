<?php

namespace Database\Seeders;

use App\Models\UnidadeMedida;
use Illuminate\Database\Seeder;

class UnidadeMedidaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!UnidadeMedida::where('sigla', 'UN')->exists()) {
            UnidadeMedida::create([
                'nome' => 'Unidade',
                'sigla' => 'UN',
            ]);
        }

        if (!UnidadeMedida::where('sigla', 'CX')->exists()) {
            UnidadeMedida::create([
                'nome' => 'Caixa',
                'sigla' => 'CX',
            ]);
        }

        if (!UnidadeMedida::where('sigla', 'L')->exists()) {
            UnidadeMedida::create([
                'nome' => 'Litro',
                'sigla' => 'L',
            ]);
        }
    }
}
