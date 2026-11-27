<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RelatoriosService;
use Database\Seeders\DemoDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DemoDatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seed_is_repeatable_and_populates_transaction_and_report_endpoints(): void
    {
        $seeder = app(DemoDatabaseSeeder::class);
        $seeder->run();
        $this->assertDemoDataIntegrity();

        $seeder->run();
        $this->assertDemoDataIntegrity();

        $admin = User::query()->where('email', 'admin@demo.baobafac.test')->firstOrFail();
        Sanctum::actingAs($admin);

        $yearlyReports = [
            'dashboard',
            'vendas',
            'pagamentos',
            'produtos',
            'stock',
            'clientes',
            'facturas',
        ];

        foreach ($yearlyReports as $report) {
            $this->get("/api/v1/relatorios/{$report}?periodo=anual")
                ->assertOk()
                ->assertHeader('content-type', 'application/pdf');
        }

        $service = app(RelatoriosService::class);
        $sales = $service->vendas(['periodo' => 'anual']);
        $this->assertSame(18, $sales['indicadores']['Vendas concluídas']);
        $this->assertSame(
            round((float) DB::table('vendas')->where('estado', 'concluida')->sum('total'), 2),
            round((float) $sales['indicadores']['Valor vendido'], 2)
        );

        $paymentReport = $service->pagamentos(['periodo' => 'anual']);
        $this->assertSame(27, $paymentReport['indicadores']['Pagamentos confirmados']);
        $this->assertSame(9, $paymentReport['indicadores']['Pagamentos pendentes']);
        $this->assertSame(8, $paymentReport['indicadores']['Pagamentos cancelados']);
        $this->assertSame(
            round((float) DB::table('pagamentos')->where('estado', 'confirmado')->sum('valor'), 2),
            round((float) $paymentReport['indicadores']['Valor aplicado a vendas'], 2)
        );

        $productReport = $service->produtos(['periodo' => 'anual']);
        $this->assertSame(50, $productReport['indicadores']['Produtos registados']);

        $stockReport = $service->stock(['periodo' => 'anual']);
        $this->assertSame(15, $stockReport['indicadores']['Produtos com stock baixo']);
        $this->assertSame(5, $stockReport['indicadores']['Produtos esgotados']);

        $customerReport = $service->clientes(['periodo' => 'anual']);
        $this->assertSame(40, $customerReport['indicadores']['Clientes registados']);

        $invoiceReport = $service->facturas(['periodo' => 'anual']);
        $this->assertSame(18, $invoiceReport['indicadores']['Facturas emitidas']);
        $this->assertSame(
            round((float) DB::table('facturas')->sum('total'), 2),
            round((float) $invoiceReport['indicadores']['Valor facturado'], 2)
        );

        $today = Carbon::today()->toDateString();
        $this->assertSame(1, $service->vendas([
            'periodo' => 'personalizado',
            'data_inicio' => $today,
            'data_fim' => $today,
        ])['indicadores']['Vendas concluídas']);

        $this->get('/api/v1/relatorios/vendas/pdf?periodo=anual')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    private function assertDemoDataIntegrity(): void
    {
        $this->assertSame(6, User::query()->where('email', 'like', '%@demo.baobafac.test')->count());
        $this->assertSame(10, DB::table('categorias')->where('nome', 'like', 'DEMO-CAT-%')->count());
        $this->assertSame(5, DB::table('unidade_medidas')->where('sigla', 'like', 'DM%')->count());
        $this->assertSame(50, DB::table('produtos')->where('nome', 'like', 'DEMO-PRODUTO-%')->count());
        $this->assertSame(40, DB::table('clientes')->where('nif', 'like', 'DEMO-NIF-%')->count());
        $this->assertSame(50, DB::table('stocks')->count());
        $this->assertSame(60, DB::table('vendas')->count());
        $this->assertSame(210, DB::table('venda_itens')->count());
        $this->assertSame(18, DB::table('facturas')->count());
        $this->assertSame(61, DB::table('factura_itens')->count());
        $this->assertSame(44, DB::table('pagamentos')->count());

        $this->assertSame(18, DB::table('vendas')->where('estado', 'concluida')->count());
        $this->assertSame(34, DB::table('vendas')->where('estado', 'pendente')->count());
        $this->assertSame(8, DB::table('vendas')->where('estado', 'cancelada')->count());
        $this->assertSame(27, DB::table('pagamentos')->where('estado', 'confirmado')->count());
        $this->assertSame(9, DB::table('pagamentos')->where('estado', 'pendente')->count());
        $this->assertSame(8, DB::table('pagamentos')->where('estado', 'cancelado')->count());

        $this->assertSame(0, DB::table('facturas')
            ->join('vendas', 'vendas.id', '=', 'facturas.venda_id')
            ->where('vendas.estado', '!=', 'concluida')
            ->count());
        $this->assertSame(0, DB::table('venda_itens')
            ->leftJoin('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
            ->leftJoin('produtos', 'produtos.id', '=', 'venda_itens.produto_id')
            ->whereNull('vendas.id')
            ->orWhereNull('produtos.id')
            ->count());

        foreach ([
            ['Produtos', 'Criação de produto'],
            ['Produtos', 'Actualização de produto'],
            ['Clientes', 'Criação de cliente'],
            ['Vendas', 'Criação de venda'],
            ['Vendas', 'Conclusão de venda'],
            ['Stock', 'stock'],
            ['Facturas', 'Emissão de factura'],
            ['Pagamentos', 'Confirmação de pagamento'],
        ] as [$module, $operation]) {
            $query = DB::table('auditoria')->where('modulo_alterado', $module);
            $operation === 'stock'
                ? $query->where('operacao_realizada', 'like', '%stock%')
                : $query->where('operacao_realizada', $operation);
            $this->assertGreaterThan(0, $query->count(), "{$module}: {$operation} audit event missing.");
        }
    }
}
