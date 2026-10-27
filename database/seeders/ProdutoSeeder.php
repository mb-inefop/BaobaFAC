<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Produtos;
use App\Models\UnidadeMedida;
use Illuminate\Database\Seeder;

class ProdutoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (!Produtos::where('codigo_produto', 'PROD-0001')->exists()) {
            Produtos::create([
                'nome' => 'Smartphone Samsung Galaxy A15',
                'descrição' => 'Smartphone com ecrã tátil e conectividade móvel.',
                'marca' => 'Samsung',
                'codigo_produto' => 'PROD-0001',
                'codigo_barra' => '5601000000011',
                'preço_compra' => 95000.00,
                'preço_venda' => 115000.00,
                'id_categoria' => Categoria::where('nome', 'Tecnologia')->first()->id,
                'IVA' => 14.00,
                'id_unidade' => UnidadeMedida::where('sigla', 'UN')->first()->id,
                'estado' => 'activo',
            ]);
        }

        if (!Produtos::where('codigo_produto', 'PROD-0002')->exists()) {
            Produtos::create([
                'nome' => 'Portátil Lenovo IdeaPad 3',
                'descrição' => 'Computador portátil para trabalho e uso diário.',
                'marca' => 'Lenovo',
                'codigo_produto' => 'PROD-0002',
                'codigo_barra' => '5601000000028',
                'preço_compra' => 285000.00,
                'preço_venda' => 340000.00,
                'id_categoria' => Categoria::where('nome', 'Tecnologia')->first()->id,
                'IVA' => 14.00,
                'id_unidade' => UnidadeMedida::where('sigla', 'UN')->first()->id,
                'estado' => 'activo',
            ]);
        }

        if (!Produtos::where('codigo_produto', 'PROD-0003')->exists()) {
            Produtos::create([
                'nome' => 'Televisor LG Smart TV 43 polegadas',
                'descrição' => 'Televisor inteligente com ecrã LED de 43 polegadas.',
                'marca' => 'LG',
                'codigo_produto' => 'PROD-0003',
                'codigo_barra' => '5601000000035',
                'preço_compra' => 230000.00,
                'preço_venda' => 275000.00,
                'id_categoria' => Categoria::where('nome', 'Eletrónicos')->first()->id,
                'IVA' => 14.00,
                'id_unidade' => UnidadeMedida::where('sigla', 'UN')->first()->id,
                'estado' => 'activo',
            ]);
        }

        if (!Produtos::where('codigo_produto', 'PROD-0004')->exists()) {
            Produtos::create([
                'nome' => 'Frigorífico Hisense',
                'descrição' => 'Frigorífico doméstico de duas portas.',
                'marca' => 'Hisense',
                'codigo_produto' => 'PROD-0004',
                'codigo_barra' => '5601000000042',
                'preço_compra' => 320000.00,
                'preço_venda' => 385000.00,
                'id_categoria' => Categoria::where('nome', 'Eletrodomésticos')->first()->id,
                'IVA' => 14.00,
                'id_unidade' => UnidadeMedida::where('sigla', 'UN')->first()->id,
                'estado' => 'activo',
            ]);
        }

        if (!Produtos::where('codigo_produto', 'PROD-0005')->exists()) {
            Produtos::create([
                'nome' => 'Máquina de lavar Hisense',
                'descrição' => 'Máquina de lavar roupa para uso doméstico.',
                'marca' => 'Hisense',
                'codigo_produto' => 'PROD-0005',
                'codigo_barra' => '5601000000059',
                'preço_compra' => 275000.00,
                'preço_venda' => 330000.00,
                'id_categoria' => Categoria::where('nome', 'Eletrodomésticos')->first()->id,
                'IVA' => 14.00,
                'id_unidade' => UnidadeMedida::where('sigla', 'UN')->first()->id,
                'estado' => 'activo',
            ]);
        }

        if (!Produtos::where('codigo_produto', 'PROD-0006')->exists()) {
            Produtos::create([
                'nome' => 'Micro-ondas Hisense',
                'descrição' => 'Micro-ondas para preparação e aquecimento de alimentos.',
                'marca' => 'Hisense',
                'codigo_produto' => 'PROD-0006',
                'codigo_barra' => '5601000000066',
                'preço_compra' => 65000.00,
                'preço_venda' => 79000.00,
                'id_categoria' => Categoria::where('nome', 'Eletrodomésticos')->first()->id,
                'IVA' => 14.00,
                'id_unidade' => UnidadeMedida::where('sigla', 'UN')->first()->id,
                'estado' => 'activo',
            ]);
        }
    }
}
