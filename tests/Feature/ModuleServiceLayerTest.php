<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ModuleServiceLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_category_stock_unit_and_product_crud_use_their_services(): void
    {
        $user = User::create([
            'name' => 'Utilizador de teste',
            'email' => 'teste@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);

        Sanctum::actingAs($user);

        $categoriaId = $this->postJson('/api/v1/categorias', ['nome' => 'Categoria teste'])
            ->assertCreated()
            ->json('categoria.id');

        $this->putJson("/api/v1/categorias/{$categoriaId}", ['nome' => 'Categoria actualizada'])
            ->assertOk()
            ->assertJsonPath('categoria.nome', 'Categoria actualizada');

        $stockId = $this->postJson('/api/v1/stocks', ['quantidade' => 12.5])
            ->assertOk()
            ->json('stock.id');

        $this->putJson("/api/v1/stocks/{$stockId}", ['quantidade' => 13.5])
            ->assertOk()
            ->assertJsonPath('stock.quantidade', 13.5);

        $unidadeId = $this->postJson('/api/v1/unidades-medidas', [
            'nome' => 'Unidade teste',
            'sigla' => 'ut',
        ])
            ->assertOk()
            ->json('unidade_medida.id');

        $this->putJson("/api/v1/unidades-medidas/{$unidadeId}", [
            'nome' => 'Unidade actualizada',
            'sigla' => 'ua',
        ])
            ->assertOk()
            ->assertJsonPath('unidade_medida.nome', 'Unidade actualizada');

        $produto = [
            'nome' => 'Produto teste',
            'descrição' => 'Descrição de teste',
            'codigo_produto' => 'TESTE-001',
            'preço_compra' => 10.25,
            'preço_venda' => 15.50,
            'id_categoria' => $categoriaId,
            'IVA' => 14,
            'id_unidade' => $unidadeId,
            'id_stock' => $stockId,
            'min_stock' => 2,
        ];

        $produtoId = $this->postJson('/api/v1/produtos', $produto)
            ->assertOk()
            ->json('produto.id');

        $this->getJson("/api/v1/produtos/{$produtoId}")
            ->assertOk()
            ->assertJsonPath('produto.id', $produtoId);

        $produto['nome'] = 'Produto actualizado';
        $this->putJson("/api/v1/produtos/{$produtoId}", $produto)
            ->assertOk()
            ->assertJsonPath('produto.nome', 'Produto actualizado');

        $this->deleteJson("/api/v1/produtos/{$produtoId}")
            ->assertOk();

        $this->deleteJson("/api/v1/stocks/{$stockId}")
            ->assertOk();

        $this->deleteJson("/api/v1/unidades-medidas/{$unidadeId}")
            ->assertOk();

        $this->deleteJson("/api/v1/categorias/{$categoriaId}")
            ->assertOk();
    }
}
