<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\FacturaItem;
use App\Models\MetodoPagamento;
use App\Models\Pagamento;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\vendas;
use App\Repositories\StockRepository;
use App\Services\VendaItemServices;
use App\Services\VendaServices;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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
            ->assertUnprocessable()
            ->assertJsonPath('message', 'A venda só pode ser concluída após a confirmação integral do pagamento.');

        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 10,
            'quantidade_reservada' => 3,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);

        $this->createCompany();
        $method = $this->createPaymentMethod('dinheiro');
        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $method->id,
            'valor' => $venda->fresh()->total,
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'confirmado');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'concluida',
        ]);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 7,
            'quantidade_reservada' => 0,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'stock_id' => $stock->id,
            'tipo' => 'saida',
            'quantidade' => 3,
            'saldo_anterior' => 10,
            'saldo_posterior' => 7,
        ]);
        $this->assertDatabaseCount('facturas', 1);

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

    public function test_sales_items_endpoint_returns_items_and_404_for_a_missing_sale(): void
    {
        $this->authenticateAsCashier();
        [$venda] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);

        $this->getJson("/api/v1/vendas/{$venda->id}/itens")
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('message', 'Lista de itens da venda')
            ->assertJsonCount(1, 'itens')
            ->assertJsonPath('itens.0.venda_id', $venda->id)
            ->assertJsonPath('itens.0.quantidade', 3);

        $this->getJson('/api/v1/vendas/999999/itens')
            ->assertNotFound();
    }

    public function test_stock_failure_rolls_back_all_movements_and_sale_status(): void
    {
        $this->authenticateAsCashier();
        [$venda, $firstStock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 2);
        [, $secondStock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3, venda: $venda);
        $this->createCompany();
        $method = $this->createPaymentMethod('electronico');
        $total = $venda->fresh()->total;
        $userId = (int) auth()->id();
        Pagamento::create([
            'venda_id' => $venda->id,
            'metodo_pagamento_id' => $method->id,
            'codigo_pagamento' => 'PAG-'.uniqid(),
            'valor' => $total,
            'valor_recebido' => $total,
            'troco' => '0.00',
            'estado' => 'confirmado',
            'registrado_por' => $userId,
            'confirmado_por' => $userId,
            'confirmado_em' => now(),
        ]);
        $secondStock->update(['quantidade' => 0]);

        $this->postJson("/api/v1/vendas/{$venda->id}/concluir")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock');

        $this->assertDatabaseHas('stocks', [
            'id' => $firstStock->id,
            'quantidade' => 10,
            'quantidade_reservada' => 2,
        ]);
        $this->assertDatabaseHas('stocks', [
            'id' => $secondStock->id,
            'quantidade' => 0,
            'quantidade_reservada' => 3,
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

    public function test_competing_sales_cannot_reserve_the_same_units_twice(): void
    {
        $this->authenticateAsCashier();
        $category = Categoria::create(['nome' => 'Categoria concorrência '.uniqid()]);
        $unit = UnidadeMedida::create([
            'nome' => 'Unidade concorrência '.uniqid(),
            'sigla' => 'c'.substr(uniqid(), 0, 5),
        ]);
        $product = Produtos::create([
            'nome' => 'Produto concorrência',
            'descrição' => 'Produto de teste',
            'codigo_produto' => 'PROD-'.uniqid(),
            'preço_compra' => 80,
            'preço_venda' => 100,
            'id_categoria' => $category->id,
            'IVA' => 0,
            'id_unidade' => $unit->id,
        ]);
        $stock = Stock::create([
            'produto_id' => $product->id,
            'quantidade' => 5,
        ]);
        $firstSale = app(VendaServices::class)->create([]);
        $secondSale = app(VendaServices::class)->create([]);
        $items = app(VendaItemServices::class);
        $items->create([
            'venda_id' => $firstSale->id,
            'produto_id' => $product->id,
            'quantidade' => 4,
        ]);

        $this->postJson('/api/v1/venda-itens', [
            'venda_id' => $secondSale->id,
            'produto_id' => $product->id,
            'quantidade' => 2,
        ])->assertUnprocessable();

        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 5,
            'quantidade_reservada' => 4,
        ]);
        $this->assertDatabaseCount('venda_itens', 1);
    }

    public function test_cancelling_a_pending_sale_releases_its_stock_reservation(): void
    {
        $this->authenticateAsCashier();
        [$venda, $stock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);

        $this->putJson("/api/v1/vendas/{$venda->id}", ['estado' => 'cancelada'])
            ->assertOk()
            ->assertJsonPath('venda.estado', 'cancelada');

        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 10,
            'quantidade_reservada' => 0,
        ]);
        $this->assertDatabaseCount('stock_movements', 0);
    }

    public function test_delete_endpoint_cancels_pending_sale_records_and_preserves_history(): void
    {
        $this->authenticateAsCashier();
        [$venda, $stock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);
        $method = $this->createPaymentMethod('electronico');
        $paymentId = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $method->id,
            'valor' => '20.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'pendente')
            ->json('pagamento.id');
        $item = $venda->itens()->firstOrFail();
        $factura = Factura::create([
            'venda_id' => $venda->id,
            'codigo_factura' => 'RASC-'.uniqid(),
            'data_emissao' => now(),
            'empresa_nome' => 'Empresa de teste',
            'empresa_nif' => 'NIF-'.uniqid(),
            'empresa_endereco' => 'Luanda',
            'subtotal' => $venda->subtotal,
            'desconto_total' => $venda->desconto_total,
            'total_iva' => $venda->total_iva,
            'total' => $venda->total,
            'estado' => 'rascunho',
        ]);
        FacturaItem::create([
            'factura_id' => $factura->id,
            'venda_item_id' => $item->id,
            'descricao' => $item->descricao_produto,
            'codigo_produto' => $item->codigo_produto,
            'quantidade' => $item->quantidade,
            'preco_unitario' => $item->preco_unitario,
            'desconto' => $item->desconto,
            'taxa_iva' => $item->taxa_iva,
            'valor_iva' => $item->valor_iva,
            'subtotal' => $item->subtotal,
            'total' => $item->total,
        ]);

        $this->deleteJson("/api/v1/vendas/{$venda->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Venda cancelada com sucesso');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'cancelada',
        ]);
        $this->assertDatabaseHas('venda_itens', ['id' => $item->id, 'venda_id' => $venda->id]);
        $this->assertDatabaseHas('pagamentos', ['id' => $paymentId, 'estado' => 'cancelado']);
        $this->assertDatabaseHas('facturas', ['id' => $factura->id, 'estado' => 'cancelada']);
        $this->assertDatabaseHas('factura_itens', [
            'factura_id' => $factura->id,
            'venda_item_id' => $item->id,
        ]);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 10,
            'quantidade_reservada' => 0,
        ]);
    }

    public function test_cancellation_rejects_confirmed_payments_without_changing_records(): void
    {
        $this->authenticateAsCashier();
        [$venda, $stock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);
        $method = $this->createPaymentMethod('dinheiro');
        $paymentId = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $method->id,
            'valor' => '20.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'confirmado')
            ->json('pagamento.id');

        $this->putJson("/api/v1/vendas/{$venda->id}", ['estado' => 'cancelada'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('estado');

        $this->assertDatabaseHas('vendas', ['id' => $venda->id, 'estado' => 'pendente']);
        $this->assertDatabaseHas('pagamentos', ['id' => $paymentId, 'estado' => 'confirmado']);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 10,
            'quantidade_reservada' => 3,
        ]);
    }

    public function test_cancellation_rolls_back_pending_payment_changes_if_reservation_release_fails(): void
    {
        $this->authenticateAsCashier();
        [$venda, $stock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);
        $method = $this->createPaymentMethod('electronico');
        $paymentId = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $method->id,
            'valor' => '20.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'pendente')
            ->json('pagamento.id');
        $stock->update(['quantidade_reservada' => 0]);

        $this->deleteJson("/api/v1/vendas/{$venda->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('stock');

        $this->assertDatabaseHas('vendas', ['id' => $venda->id, 'estado' => 'pendente']);
        $this->assertDatabaseHas('pagamentos', ['id' => $paymentId, 'estado' => 'pendente']);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 10,
            'quantidade_reservada' => 0,
        ]);
    }

    public function test_completed_sale_with_issued_invoice_cannot_be_deleted(): void
    {
        $this->authenticateAsCashier();
        [$venda, $stock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);
        $this->createCompany();
        $method = $this->createPaymentMethod('dinheiro');
        $paymentId = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $method->id,
            'valor' => $venda->fresh()->total,
        ])->assertCreated()->json('pagamento.id');
        $itemId = $venda->itens()->value('id');

        $this->deleteJson("/api/v1/vendas/{$venda->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('estado');

        $this->assertDatabaseHas('vendas', ['id' => $venda->id, 'estado' => 'concluida']);
        $this->assertDatabaseHas('venda_itens', ['id' => $itemId, 'venda_id' => $venda->id]);
        $this->assertDatabaseHas('pagamentos', ['id' => $paymentId, 'estado' => 'confirmado']);
        $this->assertDatabaseHas('facturas', ['venda_id' => $venda->id, 'estado' => 'emitida']);
        $this->assertDatabaseHas('factura_itens', ['venda_item_id' => $itemId]);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 7,
            'quantidade_reservada' => 0,
        ]);
    }

    public function test_stock_locks_are_ordered_by_product_id_for_multi_product_sales(): void
    {
        $this->authenticateAsCashier();
        [$venda, $firstStock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 1);
        [, $secondStock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 1, venda: $venda);
        $lockingQuery = null;

        DB::listen(function (QueryExecuted $query) use (&$lockingQuery): void {
            $sql = strtolower($query->sql);

            if (str_contains($sql, 'stocks') && str_contains($sql, 'produto_id') && str_contains($sql, 'order by')) {
                $lockingQuery = $sql;
            }
        });

        $stocks = app(StockRepository::class)->findForProductsForUpdate([
            $secondStock->produto_id,
            $firstStock->produto_id,
        ]);

        $this->assertSame(
            [$firstStock->produto_id, $secondStock->produto_id],
            $stocks->keys()->map(fn ($id): int => (int) $id)->all()
        );
        $this->assertNotNull($lockingQuery);
        $this->assertMatchesRegularExpression('/order by .*produto_id.*asc/', $lockingQuery);
    }

    public function test_manual_stock_adjustment_cannot_consume_reserved_units(): void
    {
        $this->authenticateAsAdmin();
        [$venda, $stock] = $this->createSaleWithItem(stockQuantity: 10, itemQuantity: 3);

        $this->patchJson("/api/v1/stocks/{$stock->id}", [
            'quantidade' => 2,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('quantidade');

        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 10,
            'quantidade_reservada' => 3,
        ]);
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);
    }

    private function authenticateAsCashier(): void
    {
        Sanctum::actingAs($this->createUserWithRole('caixa'));
    }

    private function authenticateAsAdmin(): void
    {
        Sanctum::actingAs($this->createUserWithRole('admin'));
    }

    private function createUserWithRole(string $role): User
    {
        $user = User::create([
            'name' => 'Caixa de teste',
            'email' => $role.'-'.uniqid().'@example.com',
            'BI' => 'BI-'.uniqid(),
            'telefone' => '927727277',
            'password' => 'senha-segura',
            'estado' => 'Activo',
        ]);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function createSale(): vendas
    {
        return app(VendaServices::class)->create([]);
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

        app(VendaItemServices::class)->create([
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => $itemQuantity,
        ]);

        return [$venda, $stock];
    }

    private function createCompany(): Empresa
    {
        return Empresa::create([
            'nome' => 'Empresa de teste',
            'nif' => 'NIF-'.uniqid(),
            'endereco' => 'Luanda',
        ]);
    }

    private function createPaymentMethod(string $code): MetodoPagamento
    {
        return MetodoPagamento::create([
            'nome' => ucfirst($code),
            'codigo' => $code,
            'estado' => 'activo',
        ]);
    }
}
