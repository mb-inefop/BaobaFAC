<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\FacturaItem;
use App\Models\MetodoPagamento;
use App\Models\Pagamento;
use App\Models\Produtos;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\VendaItem;
use App\Models\vendas;
use App\Repositories\FacturaItemRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Mockery;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FacturaTest extends TestCase
{
    use RefreshDatabase;

    public function test_factura_uses_sale_and_product_snapshots_and_copies_financial_values(): void
    {
        $this->authenticateAsCashier();
        $empresa = $this->createCompany();
        [$venda, $produto] = $this->createSaleWithItems();

        $produto->update([
            'nome' => 'Nome actualizado',
            'codigo_produto' => 'COD-ACTUALIZADO',
            'preço_venda' => 999,
            'IVA' => 0,
        ]);
        $empresa->update(['nome' => 'Empresa Actualizada']);

        $response = $this->postJson('/api/v1/facturas', ['venda_id' => $venda->id])
            ->assertCreated()
            ->assertJsonPath('factura.venda_id', $venda->id)
            ->assertJsonPath('factura.empresa_nome', 'Empresa Original')
            ->assertJsonPath('factura.subtotal', '200.00')
            ->assertJsonPath('factura.desconto_total', '20.00')
            ->assertJsonPath('factura.total_iva', '25.20')
            ->assertJsonPath('factura.total', '205.20')
            ->assertJsonPath('factura.itens.0.descricao', 'Produto Original')
            ->assertJsonPath('factura.itens.0.codigo_produto', 'PROD-ORIGINAL')
            ->assertJsonPath('factura.itens.0.preco_unitario', '100.00')
            ->assertJsonPath('factura.itens.0.taxa_iva', '14.00')
            ->assertJsonPath('factura.itens.0.total', '205.20');

        $this->assertDatabaseHas('facturas', [
            'id' => $response->json('factura.id'),
            'venda_id' => $venda->id,
        ]);
        $this->assertDatabaseCount('factura_itens', 1);
    }

    public function test_emission_rejects_a_pending_sale_that_has_items(): void
    {
        $this->authenticateAsCashier();
        $this->createCompany();
        [$pendingSale] = $this->createSaleWithItems(state: 'pendente');

        $this->postJson('/api/v1/facturas', ['venda_id' => $pendingSale->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'A venda deve estar concluída após o pagamento integral antes de emitir uma factura.');

        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_emission_rejects_a_completed_sale_without_items(): void
    {
        $this->authenticateAsCashier();
        $this->createCompany();
        $completedSale = $this->createSale('concluida');

        $this->postJson('/api/v1/facturas', ['venda_id' => $completedSale->id])
            ->assertUnprocessable();

        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_emission_rejects_a_completed_sale_without_full_confirmed_payment(): void
    {
        $this->authenticateAsCashier();
        $this->createCompany();
        [$sale] = $this->createSaleWithItems(withConfirmedPayment: false);

        $this->postJson('/api/v1/facturas', ['venda_id' => $sale->id])
            ->assertUnprocessable()
            ->assertJsonPath('message', 'A factura só pode ser emitida após a confirmação integral do pagamento.');

        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_emission_rejects_missing_sales_and_client_supplied_invoice_values(): void
    {
        $this->authenticateAsCashier();

        $this->postJson('/api/v1/facturas', ['venda_id' => 999999])
            ->assertNotFound();

        $this->postJson('/api/v1/facturas', [
            'venda_id' => 1,
            'total' => '0.01',
            'estado' => 'emitida',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['total', 'estado']);

        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_a_sale_can_only_be_invoiced_once(): void
    {
        $this->authenticateAsCashier();
        $this->createCompany();
        [$venda] = $this->createSaleWithItems();

        $this->postJson('/api/v1/facturas', ['venda_id' => $venda->id])
            ->assertCreated();

        $this->postJson('/api/v1/facturas', ['venda_id' => $venda->id])
            ->assertStatus(409);

        $this->assertDatabaseCount('facturas', 1);
        $this->assertDatabaseCount('factura_itens', 1);
    }

    public function test_item_creation_failure_rolls_back_the_invoice_and_previous_items(): void
    {
        $this->authenticateAsCashier();
        $this->createCompany();
        [$venda] = $this->createSaleWithItems(itemCount: 2);

        $createdItems = 0;
        $itemRepository = Mockery::mock(FacturaItemRepository::class);
        $itemRepository->shouldReceive('create')
            ->twice()
            ->andReturnUsing(function (array $data) use (&$createdItems): FacturaItem {
                if (++$createdItems === 2) {
                    throw new RuntimeException('Simulated invoice item persistence failure.');
                }

                return FacturaItem::create($data);
            });
        $this->app->instance(FacturaItemRepository::class, $itemRepository);

        $this->postJson('/api/v1/facturas', ['venda_id' => $venda->id])
            ->assertInternalServerError();

        $this->assertDatabaseCount('facturas', 0);
        $this->assertDatabaseCount('factura_itens', 0);
    }

    public function test_invoice_detail_items_and_pdf_are_read_from_the_persisted_invoice(): void
    {
        $this->authenticateAsCashier();
        $this->createCompany();
        [$venda] = $this->createSaleWithItems();
        $facturaId = $this->postJson('/api/v1/facturas', ['venda_id' => $venda->id])
            ->assertCreated()
            ->json('factura.id');

        $this->getJson("/api/v1/facturas/{$facturaId}")
            ->assertOk()
            ->assertJsonPath('factura.itens.0.descricao', 'Produto Original');

        $codigoFactura = $this->getJson("/api/v1/facturas/{$facturaId}")
            ->json('factura.codigo_factura');

        $this->getJson("/api/v1/facturas/{$codigoFactura}")
            ->assertOk()
            ->assertJsonPath('factura.id', $facturaId);

        $this->getJson("/api/v1/facturas/{$venda->id}")
            ->assertOk()
            ->assertJsonPath('factura.id', $facturaId);

        $this->getJson("/api/v1/facturas/{$facturaId}/itens")
            ->assertOk()
            ->assertJsonPath('itens.0.descricao', 'Produto Original');

        $this->getJson("/api/v1/facturas/{$codigoFactura}/itens")
            ->assertOk()
            ->assertJsonPath('itens.0.descricao', 'Produto Original');

        $this->get("/api/v1/facturas/{$facturaId}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/api/v1/facturas/{$codigoFactura}/pdf?download=true")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->getJson('/api/v1/facturas/999999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Factura não encontrada. Informe o ID, o código da factura ou o ID da venda associada.');

        $this->assertDatabaseCount('facturas', 1);
    }

    public function test_invoice_routes_require_authentication(): void
    {
        $this->getJson('/api/v1/facturas')->assertUnauthorized();
        $this->postJson('/api/v1/facturas', ['venda_id' => 1])->assertUnauthorized();
    }

    private function authenticateAsCashier(): User
    {
        $user = User::create([
            'name' => 'Caixa de facturação',
            'email' => 'factura-'.uniqid().'@example.com',
            'BI' => 'BI-'.uniqid(),
            'telefone' => 927727277,
            'password' => 'senha-segura',
        ]);
        $user->assignRole(Role::findOrCreate('caixa', 'web'));

        Sanctum::actingAs($user);

        return $user;
    }

    private function createCompany(): Empresa
    {
        return Empresa::create([
            'nome' => 'Empresa Original',
            'nif' => 'NIF-'.uniqid(),
            'endereco' => 'Luanda',
            'email' => 'empresa@example.com',
            'telefone' => '927727277',
        ]);
    }

    private function createSale(string $estado): vendas
    {
        return vendas::create([
            'codigo_venda' => 'VEN-'.uniqid(),
            'subtotal' => '0.00',
            'desconto_total' => '0.00',
            'total_iva' => '0.00',
            'total' => '0.00',
            'estado' => $estado,
        ]);
    }

    /**
     * @return array{vendas, Produtos}
     */
    private function createSaleWithItems(
        int $itemCount = 1,
        string $state = 'concluida',
        bool $withConfirmedPayment = true
    ): array {
        $categoria = Categoria::create(['nome' => 'Categoria '.uniqid()]);
        $unidade = UnidadeMedida::create([
            'nome' => 'Unidade '.uniqid(),
            'sigla' => 'u'.substr(uniqid(), 0, 5),
        ]);
        $produto = Produtos::create([
            'nome' => 'Produto Original',
            'descrição' => 'Descrição de teste',
            'codigo_produto' => 'PROD-ORIGINAL',
            'preço_compra' => 80,
            'preço_venda' => 100,
            'id_categoria' => $categoria->id,
            'IVA' => 14,
            'id_unidade' => $unidade->id,
        ]);
        $venda = $this->createSale($state);

        for ($index = 0; $index < $itemCount; $index++) {
            VendaItem::create([
                'venda_id' => $venda->id,
                'produto_id' => $produto->id,
                'descricao_produto' => 'Produto Original',
                'codigo_produto' => 'PROD-ORIGINAL',
                'quantidade' => 2,
                'preco_unitario' => '100.00',
                'desconto' => '10.00',
                'taxa_iva' => '14.00',
                'valor_iva' => '25.20',
                'subtotal' => '200.00',
                'total' => '205.20',
            ]);
        }

        $venda->update([
            'subtotal' => $this->formatMinorUnits(20000 * $itemCount),
            'desconto_total' => $this->formatMinorUnits(2000 * $itemCount),
            'total_iva' => $this->formatMinorUnits(2520 * $itemCount),
            'total' => $this->formatMinorUnits(20520 * $itemCount),
        ]);

        if ($state === 'concluida' && $withConfirmedPayment) {
            $method = MetodoPagamento::create([
                'nome' => 'Dinheiro',
                'codigo' => 'dinheiro',
                'estado' => 'activo',
            ]);
            $total = $this->formatMinorUnits(20520 * $itemCount);
            Pagamento::create([
                'venda_id' => $venda->id,
                'metodo_pagamento_id' => $method->id,
                'codigo_pagamento' => 'PAG-'.uniqid(),
                'valor' => $total,
                'valor_recebido' => $total,
                'troco' => '0.00',
                'estado' => 'confirmado',
                'registrado_por' => auth()->id(),
                'confirmado_por' => auth()->id(),
                'confirmado_em' => now(),
            ]);
        }

        return [$venda, $produto];
    }

    private function formatMinorUnits(int $minorUnits): string
    {
        return intdiv($minorUnits, 100).'.'.str_pad(
            (string) ($minorUnits % 100),
            2,
            '0',
            STR_PAD_LEFT
        );
    }
}
