<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\VendaItem;
use App\Models\vendas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendaConcluirTest extends TestCase
{
    use RefreshDatabase;

    public function test_concluding_sale_registers_stock_out_and_prevents_duplicate_conclusion(): void
    {
        $this->authenticateAsCashier();
        [$venda, $stock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);

        $this->postJson("/api/v1/vendas/{$venda->id}/concluir")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('venda.estado', 'concluida');

        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 7,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'stock_id' => $stock->id,
            'tipo' => 'saida',
            'quantidade' => 3,
            'saldo_anterior' => 10,
            'saldo_posterior' => 7,
        ]);

        $this->postJson("/api/v1/vendas/{$venda->id}/concluir")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Esta venda já foi concluída.');

        $this->assertDatabaseCount('stock_movements', 1);
    }

    public function test_sale_without_items_cannot_be_concluded(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale();

        $this->postJson("/api/v1/vendas/{$venda->id}/concluir")
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Não é possível concluir uma venda sem itens.');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_stock_failure_rolls_back_all_movements_and_sale_status(): void
    {
        $this->authenticateAsCashier();
        [$venda, $firstStock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 2);
        [, $secondStock] = $this->createSaleWithItem(stockQuantity: 1, itemQuantity: 3, venda: $venda);

        $this->postJson("/api/v1/vendas/{$venda->id}/concluir")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantidade');

        $this->assertDatabaseHas('stocks', [
            'id' => $firstStock->id,
            'quantidade' => 10,
        ]);
        $this->assertDatabaseHas('stocks', [
            'id' => $secondStock->id,
            'quantidade' => 1,
        ]);
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_venda_update_cannot_bypass_the_conclusion_flow(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale();

        $this->putJson("/api/v1/vendas/{$venda->id}", ['estado' => 'concluida'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('estado');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);
    }

    private function authenticateAsCashier(): void
    {
        $user = User::create([
            'name' => 'Caixa de teste',
            'email' => 'caixa@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);
        $user->assignRole(Role::findOrCreate('caixa', 'web'));

        Sanctum::actingAs($user);
    }

    private function createSale(): vendas
    {
        return vendas::create([
            'codigo_venda' => 'VEN-'.uniqid(),
            'subtotal' => 100,
            'total' => 100,
        ]);
    }

    /**
     * @return array{vendas, Stock}
     */
    private function createSaleWithItem(int $stockQuantity, int $itemQuantity, ?vendas $venda = null): array
    {
        $categoria = Categoria::create(['nome' => 'Categoria teste '.uniqid()]);
        $unidade = UnidadeMedida::create([
            'nome' => 'Unidade teste '.uniqid(),
            'sigla' => 'u'.substr(uniqid(), 0, 5),
        ]);
        $produto = Produtos::create([
            'nome' => 'Produto teste',
            'descrição' => 'Descrição de teste',
            'codigo_produto' => 'PROD-'.uniqid(),
            'preço_compra' => 80,
            'preço_venda' => 100,
            'id_categoria' => $categoria->id,
            'IVA' => 14,
            'id_unidade' => $unidade->id,
        ]);
        $stock = Stock::create([
            'produto_id' => $produto->id,
            'quantidade' => $stockQuantity,
        ]);
        $venda ??= $this->createSale();

        VendaItem::create([
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => $itemQuantity,
            'preco_unitario' => 100,
            'desconto' => 0,
            'taxa_iva' => 14,
            'valor_iva' => 14,
            'subtotal' => 100,
            'total' => 114,
        ]);

        return [$venda, $stock];
    }
}
