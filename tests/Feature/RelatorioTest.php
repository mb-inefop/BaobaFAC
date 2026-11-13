<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Factura;
use App\Models\MetodoPagamento;
use App\Models\Pagamento;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\stockMoviment;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\VendaItem;
use App\Models\vendas;
use App\Services\RelatoriosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RelatorioTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->manager = $this->makeManager();
        Sanctum::actingAs($this->manager);
    }

    public function test_all_report_endpoints_return_valid_pdf_even_without_results(): void
    {
        foreach (['dashboard', 'vendas', 'pagamentos', 'produtos', 'stock', 'clientes', 'facturas'] as $report) {
            $response = $this->get("/api/v1/relatorios/{$report}?periodo=mensal");
            $response->assertOk()
                ->assertHeader('content-type', 'application/pdf')
                ->assertHeader('content-disposition');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }

        $emptyReport = app(RelatoriosService::class)->dashboard();
        $this->assertStringContainsString('Não foram encontrados resultados', $emptyReport['observacoes'][0]);
    }

    public function test_pdf_endpoint_can_force_download(): void
    {
        $response = $this->get('/api/v1/relatorios/vendas?download=true')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('attachment', $response->headers->get('content-disposition'));
    }

    public function test_report_filters_and_custom_period_are_applied_individually_and_together(): void
    {
        [$category, $customer, $product, $paymentMethod, $sale] = $this->createReportData();
        $today = now()->toDateString();
        $service = app(RelatoriosService::class);

        $sales = $service->vendas([
            'periodo' => 'personalizado',
            'data_inicio' => $today,
            'data_fim' => $today,
            'cliente_id' => $customer->id,
            'operador_id' => $this->manager->id,
            'produto_id' => $product->id,
        ]);
        $this->assertSame(1, $sales['indicadores']['Vendas concluídas']);
        $this->assertSame(100.0, $sales['indicadores']['Valor vendido']);
        $this->assertSame($this->manager->id, $sales['tabelas']['Vendas por operador'][0]['operador_id']);
        $this->assertSame(1, $sales['tabelas']['Vendas por operador'][0]['quantidade_vendas']);
        $this->assertSame('personalizado', $sales['periodo']['periodo']);

        $payments = $service->pagamentos([
            'periodo' => 'personalizado',
            'data_inicio' => $today,
            'data_fim' => $today,
            'cliente_id' => $customer->id,
            'operador_id' => $this->manager->id,
            'metodo_pagamento_id' => $paymentMethod->id,
        ]);
        $this->assertSame(1, $payments['indicadores']['Pagamentos confirmados']);
        $this->assertSame(1, $payments['indicadores']['Pagamentos pendentes']);
        $this->assertSame(1, $payments['indicadores']['Pagamentos cancelados']);
        $this->assertSame(25.0, $payments['indicadores']['Valor pendente']);
        $this->assertSame(10.0, $payments['indicadores']['Valor cancelado']);
        $this->assertSame(100.0, $payments['indicadores']['Valor recebido']);
        $this->assertSame(0.0, $payments['indicadores']['Valor em dívida']);
        $this->assertSame(1, $service->pagamentos([
            'periodo' => 'mensal',
            'estado' => 'confirmado',
        ])['indicadores']['Pagamentos confirmados']);

        $products = $service->produtos([
            'periodo' => 'mensal',
            'produto_id' => $product->id,
            'categoria_id' => $category->id,
            'estado' => 'activo',
        ]);
        $this->assertSame(1, $products['indicadores']['Produtos registados']);
        $this->assertSame(2, $products['indicadores']['Unidades vendidas']);

        $stock = $service->stock([
            'periodo' => 'mensal',
            'produto_id' => $product->id,
            'categoria_id' => $category->id,
            'tipo_movimento' => 'entrada',
            'situacao_stock' => 'baixo',
        ]);
        $this->assertSame(1, $stock['indicadores']['Produtos com stock baixo']);
        $this->assertSame(5, $stock['indicadores']['Unidades entradas no período']);

        $customers = $service->clientes([
            'periodo' => 'personalizado',
            'data_inicio' => $today,
            'data_fim' => $today,
            'cliente_id' => $customer->id,
            'tipo_cliente' => 'empresa',
        ]);
        $this->assertSame(1, $customers['indicadores']['Clientes com compras no período']);

        $invoices = $service->facturas([
            'periodo' => 'personalizado',
            'data_inicio' => $today,
            'data_fim' => $today,
            'cliente_id' => $customer->id,
            'estado' => 'emitida',
        ]);
        $this->assertSame(1, $invoices['indicadores']['Facturas emitidas']);
        $this->assertSame(14.0, $invoices['indicadores']['IVA facturado']);
        $this->assertSame($sale->id, $sale->refresh()->id);
    }

    public function test_each_report_rejects_invalid_or_unrelated_filters(): void
    {
        $this->getJson('/api/v1/relatorios/vendas?estado=emitida')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/pagamentos?produto_id=1')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/stock?tipo_movimento=transferencia')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/produtos?estado=disponivel')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/clientes?tipo_cliente=vip')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/facturas?estado=pendente')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/dashboard?cliente_id=1')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/vendas?periodo=personalizado&data_inicio=2026-11-02')->assertUnprocessable();
        $this->getJson('/api/v1/relatorios/vendas?periodo=personalizado&data_inicio=2026-11-03&data_fim=2026-11-02')->assertUnprocessable();
    }

    private function createReportData(): array
    {
        $category = Categoria::factory()->create();
        $customer = Cliente::factory()->create(['tipo' => 'empresa']);
        $unit = UnidadeMedida::factory()->create();
        $product = Produtos::factory()->create([
            'id_categoria' => $category->id,
            'id_unidade' => $unit->id,
            'estado' => 'activo',
        ]);
        $paymentMethod = MetodoPagamento::factory()->create();
        $sale = vendas::create([
            'codigo_venda' => 'VEN-REPORT-001',
            'cliente_id' => $customer->id,
            'user_id' => $this->manager->id,
            'subtotal' => 100,
            'desconto_total' => 0,
            'total_iva' => 14,
            'total' => 100,
            'estado' => 'concluida',
        ]);
        VendaItem::create([
            'venda_id' => $sale->id,
            'produto_id' => $product->id,
            'quantidade' => 2,
            'preco_unitario' => 50,
            'desconto' => 0,
            'taxa_iva' => 14,
            'valor_iva' => 14,
            'subtotal' => 100,
            'total' => 100,
        ]);
        Pagamento::create([
            'venda_id' => $sale->id,
            'metodo_pagamento_id' => $paymentMethod->id,
            'codigo_pagamento' => 'PAY-REPORT-001',
            'valor' => 100,
            'valor_recebido' => 100,
            'troco' => 0,
            'estado' => 'confirmado',
            'registrado_por' => $this->manager->id,
            'confirmado_por' => $this->manager->id,
            'confirmado_em' => now(),
        ]);
        foreach ([
            ['codigo_pagamento' => 'PAY-REPORT-002', 'valor' => 25, 'estado' => 'pendente'],
            ['codigo_pagamento' => 'PAY-REPORT-003', 'valor' => 10, 'estado' => 'cancelado'],
        ] as $payment) {
            Pagamento::create([
                'venda_id' => $sale->id,
                'metodo_pagamento_id' => $paymentMethod->id,
                ...$payment,
                'registrado_por' => $this->manager->id,
            ]);
        }
        $stock = Stock::create(['produto_id' => $product->id, 'quantidade' => 2, 'quantidade_minima' => 3]);
        stockMoviment::create([
            'stock_id' => $stock->id,
            'user_id' => $this->manager->id,
            'tipo' => 'entrada',
            'quantidade' => 5,
            'saldo_anterior' => 0,
            'saldo_posterior' => 5,
            'motivo' => 'Reposição',
        ]);
        Factura::create([
            'venda_id' => $sale->id,
            'codigo_factura' => 'FAC-REPORT-001',
            'data_emissao' => now(),
            'empresa_nome' => 'Empresa de teste',
            'empresa_nif' => '5000000000',
            'empresa_endereco' => 'Luanda',
            'cliente_id' => $customer->id,
            'cliente_nome' => $customer->nome,
            'subtotal' => 86,
            'desconto_total' => 0,
            'total_iva' => 14,
            'total' => 100,
            'estado' => 'emitida',
        ]);

        return [$category, $customer, $product, $paymentMethod, $sale];
    }

    private function makeManager(): User
    {
        Role::firstOrCreate(['name' => 'gerente', 'guard_name' => 'web']);

        $user = User::create([
            'name' => 'Gerente de teste',
            'email' => 'gerente@example.com',
            'BI' => '123456789LA',
            'telefone' => 912345678,
            'password' => 'senha-segura',
        ]);
        $user->assignRole('gerente');

        return $user;
    }
}
