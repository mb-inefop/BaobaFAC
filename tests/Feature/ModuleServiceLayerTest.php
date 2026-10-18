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

        $this->getJson('/api/v1/categorias')
            ->assertOk()
            ->assertJsonPath('categorias.0.id', $categoriaId);

        $this->putJson("/api/v1/categorias/{$categoriaId}", ['nome' => 'Categoria actualizada'])
            ->assertOk()
            ->assertJsonPath('categoria.nome', 'Categoria actualizada');

        $this->patchJson("/api/v1/categorias/{$categoriaId}", ['estado' => 'Inactivo'])
            ->assertOk()
            ->assertJsonPath('categoria.estado', 'Inactivo');

        $stockId = $this->postJson('/api/v1/stocks', ['quantidade' => 12.5])
            ->assertOk()
            ->json('stock.id');

        $this->getJson('/api/v1/stocks')
            ->assertOk()
            ->assertJsonPath('stocks.0.id', $stockId);

        $this->putJson("/api/v1/stocks/{$stockId}", ['quantidade' => 13.5])
            ->assertOk()
            ->assertJsonPath('stock.quantidade', 13.5);

        $this->patchJson("/api/v1/stocks/{$stockId}", ['quantidade' => 14.5])
            ->assertOk()
            ->assertJsonPath('stock.quantidade', 14.5);

        $unidadeId = $this->postJson('/api/v1/unidades-medidas', [
            'nome' => 'Unidade teste',
            'sigla' => 'ut',
        ])
            ->assertOk()
            ->json('unidade_medida.id');

        $this->getJson('/api/v1/unidades-medidas')
            ->assertOk()
            ->assertJsonPath('unidades_medida.0.id', $unidadeId);

        $this->putJson("/api/v1/unidades-medidas/{$unidadeId}", [
            'nome' => 'Unidade actualizada',
            'sigla' => 'ua',
        ])
            ->assertOk()
            ->assertJsonPath('unidade_medida.nome', 'Unidade actualizada');

        $this->patchJson("/api/v1/unidades-medidas/{$unidadeId}", ['sigla' => 'ub'])
            ->assertOk()
            ->assertJsonPath('unidade_medida.sigla', 'ub');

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

        $this->getJson('/api/v1/produtos')
            ->assertOk()
            ->assertJsonPath('produtos.0.id', $produtoId);

        $this->getJson("/api/v1/produtos/{$produtoId}")
            ->assertOk()
            ->assertJsonPath('produto.id', $produtoId);

        $this->assertSame($categoriaId, \App\Models\Produtos::findOrFail($produtoId)->categoria->id);
        $this->assertSame($unidadeId, \App\Models\Produtos::findOrFail($produtoId)->unidade_medida->id);
        $this->assertSame($stockId, \App\Models\Produtos::findOrFail($produtoId)->stock->id);
        $this->assertSame($produtoId, \App\Models\Stock::findOrFail($stockId)->produtos->first()->id);
        $this->assertSame($produtoId, \App\Models\Categoria::findOrFail($categoriaId)->produtos->first()->id);

        $produto['nome'] = 'Produto actualizado';
        $this->putJson("/api/v1/produtos/{$produtoId}", $produto)
            ->assertOk()
            ->assertJsonPath('produto.nome', 'Produto actualizado');

        $this->patchJson("/api/v1/produtos/{$produtoId}", ['nome' => 'Produto parcial'])
            ->assertOk()
            ->assertJsonPath('produto.nome', 'Produto parcial');

        $this->deleteJson("/api/v1/stocks/{$stockId}")->assertStatus(409);
        $this->deleteJson("/api/v1/unidades-medidas/{$unidadeId}")->assertStatus(409);
        $this->deleteJson("/api/v1/categorias/{$categoriaId}")->assertStatus(409);
        $this->assertDatabaseHas('produtos', ['id' => $produtoId]);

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
