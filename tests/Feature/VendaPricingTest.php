<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\VendaItem;
use App\Models\vendas;
use App\Services\VendaItemServices;
use App\Services\VendaServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendaPricingTest extends TestCase
{
    use RefreshDatabase;

    public function test_sale_starts_without_a_customer_and_backend_initializes_its_values(): void
    {
        $user = $this->authenticateAsCashier();

        $response = $this->postJson('/api/v1/vendas')
            ->assertCreated()
            ->assertJsonPath('venda.estado', 'pendente')
            ->assertJsonPath('venda.cliente_id', null)
            ->assertJsonPath('venda.subtotal', '0.00')
            ->assertJsonPath('venda.desconto_total', '0.00')
            ->assertJsonPath('venda.total_iva', '0.00')
            ->assertJsonPath('venda.total', '0.00')
            ->assertJsonPath('venda.user_id', $user->id);

        $this->assertStringStartsWith('VEN-', $response->json('venda.codigo_venda'));
    }

    public function test_sale_creation_accepts_and_processes_nested_items(): void
    {
        $this->authenticateAsCashier();
        $produto = $this->createProduct();

        $response = $this->postJson('/api/v1/vendas', [
            'itens' => [[
                'produto_id' => $produto->id,
                'quantidade' => 2,
                'desconto' => 10,
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('venda.subtotal', '200.00')
            ->assertJsonPath('venda.desconto_total', '20.00')
            ->assertJsonPath('venda.total_iva', '25.20')
            ->assertJsonPath('venda.total', '205.20');

        $this->assertDatabaseHas('venda_itens', [
            'venda_id' => $response->json('venda.id'),
            'produto_id' => $produto->id,
            'quantidade' => 2,
        ]);
        $this->assertDatabaseHas('stocks', [
            'produto_id' => $produto->id,
            'quantidade' => 20,
            'quantidade_reservada' => 2,
        ]);
        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_sale_creation_rejects_backend_owned_fields(): void
    {
        $this->authenticateAsCashier();

        $this->postJson('/api/v1/vendas', [
            'codigo_venda' => 'MANIPULADO',
            'subtotal' => 1,
            'desconto_total' => 0,
            'total_iva' => 0,
            'total' => 1,
            'estado' => 'cancelada',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'codigo_venda',
                'subtotal',
                'desconto_total',
                'total_iva',
                'total',
                'estado',
            ]);

        $this->assertDatabaseCount('vendas', 0);

        $venda = $this->createSale();
        $this->putJson("/api/v1/vendas/{$venda->id}", ['total' => 0.01])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('total');
    }

    public function test_item_creation_calculates_prices_and_sale_totals_from_product_data(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale();
        $produto = $this->createProduct();

        $response = $this->postJson('/api/v1/venda-itens', [
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => 2,
            'desconto' => 10,
        ])
            ->assertCreated()
            ->assertJsonPath('venda_item.preco_unitario', '100.00')
            ->assertJsonPath('venda_item.descricao_produto', $produto->nome)
            ->assertJsonPath('venda_item.codigo_produto', $produto->codigo_produto)
            ->assertJsonPath('venda_item.desconto', '10.00')
            ->assertJsonPath('venda_item.taxa_iva', '14.00')
            ->assertJsonPath('venda_item.subtotal', '200.00')
            ->assertJsonPath('venda_item.valor_iva', '25.20')
            ->assertJsonPath('venda_item.total', '205.20');

        $itemId = $response->json('venda_item.id');
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'subtotal' => '200.00',
            'desconto_total' => '20.00',
            'total_iva' => '25.20',
            'total' => '205.20',
        ]);

        $produto->update(['preço_venda' => 150, 'IVA' => 20]);
        $this->assertDatabaseHas('venda_itens', [
            'id' => $itemId,
            'descricao_produto' => $produto->nome,
            'codigo_produto' => $produto->codigo_produto,
            'preco_unitario' => '100.00',
            'taxa_iva' => '14.00',
            'valor_iva' => '25.20',
            'total' => '205.20',
        ]);
    }

    public function test_item_creation_rejects_client_supplied_financial_values(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale();
        $produto = $this->createProduct();

        $this->postJson('/api/v1/venda-itens', [
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'preco_unitario' => 0.01,
            'taxa_iva' => 0,
            'valor_iva' => 0,
            'subtotal' => 0.01,
            'total' => 0.01,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'preco_unitario',
                'taxa_iva',
                'valor_iva',
                'subtotal',
                'total',
            ]);

        $this->assertDatabaseCount('venda_itens', 0);
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'subtotal' => '0.00',
            'total' => '0.00',
        ]);
    }

    public function test_item_update_rejects_client_supplied_financial_values(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale();
        $produto = $this->createProduct();
        $item = app(VendaItemServices::class)->create([
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => 1,
        ]);

        $this->putJson("/api/v1/venda-itens/{$item->id}", [
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'preco_unitario' => 0.01,
            'taxa_iva' => 0,
            'valor_iva' => 0,
            'subtotal' => 0.01,
            'total' => 0.01,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'preco_unitario',
                'taxa_iva',
                'valor_iva',
                'subtotal',
                'total',
            ]);

        $this->assertDatabaseHas('venda_itens', [
            'id' => $item->id,
            'preco_unitario' => '100.00',
            'total' => '114.00',
        ]);
    }

    public function test_sale_item_can_be_updated_without_resending_its_product(): void
    {
        $this->authenticateAsCashier();
        $produto = $this->createProduct();
        $venda = app(VendaServices::class)->create([
            'itens' => [[
                'produto_id' => $produto->id,
                'quantidade' => 2,
            ]],
        ]);
        $item = $venda->itens()->firstOrFail();

        $this->putJson("/api/v1/vendas/{$venda->id}/itens", [
            'item_id' => $item->id,
            'quantidade' => 3,
        ])->assertOk();

        $this->assertDatabaseHas('venda_itens', [
            'id' => $item->id,
            'quantidade' => 3,
            'subtotal' => '300.00',
            'total' => '342.00',
        ]);
        $this->assertDatabaseHas('stocks', [
            'produto_id' => $produto->id,
            'quantidade_reservada' => 3,
        ]);
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'subtotal' => '300.00',
            'total' => '342.00',
        ]);
    }

    public function test_removing_pending_sale_item_releases_stock_and_recalculates_sale_totals(): void
    {
        $this->authenticateAsCashier();
        $produto = $this->createProduct();
        $venda = app(VendaServices::class)->create([
            'itens' => [[
                'produto_id' => $produto->id,
                'quantidade' => 2,
            ]],
        ]);
        $item = $venda->itens()->firstOrFail();

        $this->deleteJson("/api/v1/Vendas/{$item->id}/itens")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('venda_itens', ['id' => $item->id]);
        $this->assertDatabaseHas('stocks', [
            'produto_id' => $produto->id,
            'quantidade' => 20,
            'quantidade_reservada' => 0,
        ]);
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'subtotal' => '0.00',
            'desconto_total' => '0.00',
            'total_iva' => '0.00',
            'total' => '0.00',
        ]);
    }

    public function test_totals_failure_rolls_back_item_creation_and_sale_update(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale();
        $produto = $this->createProduct();

        VendaItem::create([
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => 1,
            'preco_unitario' => 100,
            'desconto' => 0,
            'taxa_iva' => 14,
            'valor_iva' => 0,
            'subtotal' => 100,
            'total' => 200,
        ]);

        $this->postJson('/api/v1/venda-itens', [
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => 1,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('total');

        $this->assertDatabaseCount('venda_itens', 1);
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'subtotal' => '0.00',
            'total' => '0.00',
        ]);
    }

    private function authenticateAsCashier(): User
    {
        $user = User::create([
            'name' => 'Caixa de teste',
            'email' => 'caixa-'.uniqid().'@example.com',
            'BI' => 'BI-'.uniqid(),
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);
        $user->assignRole(Role::findOrCreate('caixa', 'web'));

        Sanctum::actingAs($user);

        return $user;
    }

    private function createSale(): vendas
    {
        return app(VendaServices::class)->create([]);
    }

    private function createProduct(): Produtos
    {
        $categoria = Categoria::create(['nome' => 'Categoria '.uniqid()]);
        $unidade = UnidadeMedida::create([
            'nome' => 'Unidade '.uniqid(),
            'sigla' => 'u'.substr(uniqid(), 0, 5),
        ]);
        $produto = Produtos::create([
            'nome' => 'Produto '.uniqid(),
            'descrição' => 'Descrição de teste',
            'codigo_produto' => 'PROD-'.uniqid(),
            'preço_compra' => 80,
            'preço_venda' => 100,
            'id_categoria' => $categoria->id,
            'IVA' => 14,
            'id_unidade' => $unidade->id,
        ]);
        Stock::create([
            'produto_id' => $produto->id,
            'quantidade' => 20,
        ]);

        return $produto;
    }
}
