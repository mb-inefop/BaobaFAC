<?php

namespace Database\Seeders;

use App\Models\Categoria;
use Illuminate\Database\Seeder;

class CategoriaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!Categoria::where('nome', 'Tecnologia')->exists()) {
            Categoria::create([
                'nome' => 'Tecnologia',
                'descricao' => 'Equipamentos e acessórios de tecnologia.',
                'estado' => 'Activo',
            ]);
        }

        if (!Categoria::where('nome', 'Eletrónicos')->exists()) {
            Categoria::create([
                'nome' => 'Eletrónicos',
                'descricao' => 'Equipamentos eletrónicos.',
                'estado' => 'Activo',
            ]);
        }

        if (!Categoria::where('nome', 'Eletrodomésticos')->exists()) {
            Categoria::create([
                'nome' => 'Eletrodomésticos',
                'descricao' => 'Aparelhos e equipamentos domésticos.',
                'estado' => 'Activo',
            ]);
        }
    }
}
