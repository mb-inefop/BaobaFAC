<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\Factura;
use App\Models\MetodoPagamento;
use App\Models\Pagamento;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\vendas;
use App\Services\CategoriaServices;
use App\Services\ClienteServices;
use App\Services\FacturaServices;
use App\Services\MetodoPagamentoService;
use App\Services\PagamentoService;
use App\Services\ProdutoServices;
use App\Services\StockServices;
use App\Services\UnidadeMedidaServices;
use App\Services\UserServices;
use App\Services\VendaItemServices;
use App\Services\VendaServices;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DemoDatabaseSeeder extends Seeder
{
    private const DEMO_PASSWORD = 'DemoBaobab2026!';

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Os dados de demonstração só podem ser gerados nos ambientes local ou testing.');
        }

        Carbon::setTestNow();

        try {
            DB::transaction(function (): void {
                $this->removePreviousDemoData();
                $this->ensureRoles();

                Auth::logout();
                $users = $this->createUsers();
                $admin = $users['admin'];
                Auth::login($admin);

                $categories = $this->createCategories();
                $units = $this->createUnits();
                $customers = $this->createCustomers();
                $products = $this->createProducts($categories, $units);
                $this->createStocks($products);
                $this->ensureCompany();
                $methods = $this->ensurePaymentMethods();
                $this->createSales($users['cashiers'], $customers, $products, $methods);
            });
        } finally {
            Auth::logout();
            Carbon::setTestNow();
        }

        $this->command?->info('Base de demonstração criada: 1 administrador, 2 gerentes, 3 caixas, 10 categorias, 5 unidades, 50 produtos, 40 clientes e 60 vendas.');
    }

    private function removePreviousDemoData(): void
    {
        $userIds = User::query()
            ->where('email', 'like', '%@demo.baobafac.test')
            ->pluck('id');
        $customerIds = Cliente::query()
            ->where('nif', 'like', 'DEMO-NIF-%')
            ->pluck('id');
        $productIds = Produtos::query()
            ->where('nome', 'like', 'DEMO-PRODUTO-%')
            ->pluck('id');
        $categoryIds = Categoria::query()
            ->where('nome', 'like', 'DEMO-CAT-%')
            ->pluck('id');
        $unitIds = UnidadeMedida::query()
            ->where('sigla', 'like', 'DM%')
            ->pluck('id');

        $saleIds = vendas::query()
            ->whereIn('user_id', $userIds)
            ->whereIn('cliente_id', $customerIds)
            ->pluck('id');
        $invoiceIds = Factura::query()->whereIn('venda_id', $saleIds)->pluck('id');
        $paymentIds = Pagamento::query()->whereIn('venda_id', $saleIds)->pluck('id');
        $stockIds = Stock::query()->whereIn('produto_id', $productIds)->pluck('id');

        if ($userIds->isNotEmpty()) {
            DB::table('auditoria')->whereIn('user_id', $userIds)->delete();
        }
        if ($invoiceIds->isNotEmpty()) {
            DB::table('factura_itens')->whereIn('factura_id', $invoiceIds)->delete();
            DB::table('facturas')->whereIn('id', $invoiceIds)->delete();
        }
        if ($paymentIds->isNotEmpty()) {
            DB::table('pagamentos')->whereIn('id', $paymentIds)->delete();
        }
        if ($saleIds->isNotEmpty()) {
            DB::table('venda_itens')->whereIn('venda_id', $saleIds)->delete();
            DB::table('vendas')->whereIn('id', $saleIds)->delete();
        }
        if ($stockIds->isNotEmpty()) {
            DB::table('stock_movements')->whereIn('stock_id', $stockIds)->delete();
            DB::table('stocks')->whereIn('id', $stockIds)->delete();
        }
        if ($productIds->isNotEmpty()) {
            DB::table('produtos')->whereIn('id', $productIds)->delete();
        }
        if ($customerIds->isNotEmpty()) {
            DB::table('clientes')->whereIn('id', $customerIds)->delete();
        }
        if ($categoryIds->isNotEmpty()) {
            DB::table('categorias')->whereIn('id', $categoryIds)->delete();
        }
        if ($unitIds->isNotEmpty()) {
            DB::table('unidade_medidas')->whereIn('id', $unitIds)->delete();
        }
    }

    private function ensureRoles(): void
    {
        foreach (['admin', 'gerente', 'caixa'] as $name) {
            Role::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @return array{admin: User, managers: list<User>, cashiers: list<User>}
     */
    private function createUsers(): array
    {
        $userServices = app(UserServices::class);
        $admin = $this->createUser($userServices, 'admin', 'Administrador Demo', 'admin@demo.baobafac.test', 1);
        Auth::login($admin);

        $managers = [];
        for ($index = 1; $index <= 2; $index++) {
            $managers[] = $this->createUser(
                $userServices,
                'gerente',
                sprintf('Gerente Demo %02d', $index),
                sprintf('gerente%02d@demo.baobafac.test', $index),
                $index + 1
            );
        }

        $cashiers = [];
        for ($index = 1; $index <= 3; $index++) {
            $cashiers[] = $this->createUser(
                $userServices,
                'caixa',
                sprintf('Caixa Demo %02d', $index),
                sprintf('caixa%02d@demo.baobafac.test', $index),
                $index + 3
            );
        }

        return ['admin' => $admin, 'managers' => $managers, 'cashiers' => $cashiers];
    }

    private function createUser(
        UserServices $userServices,
        string $role,
        string $name,
        string $email,
        int $index
    ): User {
        $user = User::query()->where('email', $email)->first();
        $data = User::factory()->make([
            'name' => $name,
            'email' => $email,
            'BI' => sprintf('%07dDM%03d', $index, $index),
            'telefone' => 923000000 + $index,
            'pin_caixa' => $role === 'caixa' ? (string) (1000 + $index) : null,
            'estado' => 'Activo',
            'password' => self::DEMO_PASSWORD,
        ])->getAttributes();
        $data['role'] = $role;

        return $user
            ? $userServices->update($user->id, $data)
            : $userServices->create($data);
    }

    /**
     * @return list<int>
     */
    private function createCategories(): array
    {
        $service = app(CategoriaServices::class);
        $ids = [];

        for ($index = 1; $index <= 10; $index++) {
            $category = Categoria::factory()->make([
                'nome' => sprintf('DEMO-CAT-%02d', $index),
                'descricao' => sprintf('Categoria fictícia de demonstração %02d.', $index),
                'estado' => 'Activo',
            ]);
            $ids[] = $service->create($category->getAttributes())->id;
        }

        return $ids;
    }

    /**
     * @return list<int>
     */
    private function createUnits(): array
    {
        $service = app(UnidadeMedidaServices::class);
        $units = [
            ['nome' => 'DEMO-Unidade', 'sigla' => 'DMUN'],
            ['nome' => 'DEMO-Caixa', 'sigla' => 'DMCX'],
            ['nome' => 'DEMO-Litro', 'sigla' => 'DML'],
            ['nome' => 'DEMO-Quilograma', 'sigla' => 'DMKG'],
            ['nome' => 'DEMO-Pacote', 'sigla' => 'DMPCT'],
        ];

        return array_map(function (array $data) use ($service): int {
            $unit = UnidadeMedida::factory()->make($data);

            return $service->create($unit->getAttributes())->id;
        }, $units);
    }

    /**
     * @return list<int>
     */
    private function createCustomers(): array
    {
        $service = app(ClienteServices::class);
        $ids = [];

        for ($index = 1; $index <= 40; $index++) {
            $customer = Cliente::factory()->make([
                'nome' => sprintf('DEMO-CLIENTE-%02d', $index),
                'nif' => sprintf('DEMO-NIF-%04d', $index),
                'email' => sprintf('cliente%02d@demo.baobafac.test', $index),
                'telefone' => sprintf('923%06d', $index),
                'tipo' => $index % 4 === 0 ? 'empresa' : 'particular',
                'estado' => 'Activo',
            ]);
            $ids[] = $service->create($customer->getAttributes())->id;
        }

        return $ids;
    }

    /**
     * @param  list<int>  $categoryIds
     * @param  list<int>  $unitIds
     * @return list<Produtos>
     */
    private function createProducts(array $categoryIds, array $unitIds): array
    {
        $service = app(ProdutoServices::class);
        $products = [];

        for ($index = 1; $index <= 50; $index++) {
            $product = Produtos::factory()->make([
                'nome' => sprintf('DEMO-PRODUTO-%02d', $index),
                'descrição' => sprintf('Produto fictício de demonstração %02d.', $index),
                'id_categoria' => $categoryIds[($index - 1) % count($categoryIds)],
                'id_unidade' => $unitIds[($index - 1) % count($unitIds)],
                'estado' => 'activo',
            ]);

            for ($attempt = 0; ; $attempt++) {
                try {
                    $products[] = $service->create($product->getAttributes());
                    break;
                } catch (UniqueConstraintViolationException $exception) {
                    if ($attempt >= 9) {
                        throw $exception;
                    }
                }
            }
        }

        $service->update($products[0]->id, ['marca' => 'DEMO Marca Actualizada']);

        return $products;
    }

    /**
     * @param  list<Produtos>  $products
     */
    private function createStocks(array $products): void
    {
        $service = app(StockServices::class);

        foreach ($products as $index => $product) {
            if ($index < 35) {
                $quantity = 1000;
                $minimum = 20;
            } elseif ($index < 45) {
                $quantity = 5;
                $minimum = 10;
            } else {
                $quantity = 0;
                $minimum = 5;
            }

            $stock = Stock::factory()->make([
                'produto_id' => $product->id,
                'quantidade' => $quantity,
                'quantidade_minima' => $minimum,
            ]);
            $service->create($stock->getAttributes());
        }
    }

    /**
     * @return array{cash: MetodoPagamento, electronic: MetodoPagamento}
     */
    private function ensurePaymentMethods(): array
    {
        $service = app(MetodoPagamentoService::class);
        $methods = [];

        foreach ([
            'dinheiro' => 'Dinheiro',
            'electronico' => 'Electrónico',
        ] as $code => $name) {
            $method = MetodoPagamento::query()->where('codigo', $code)->first();

            if (! $method) {
                $factoryMethod = MetodoPagamento::factory()->make([
                    'codigo' => $code,
                    'nome' => $name,
                    'estado' => 'activo',
                ]);
                $method = $service->create($factoryMethod->getAttributes());
            } elseif ($method->estado !== 'activo') {
                throw new RuntimeException("O método de pagamento {$code} existe mas está inactivo.");
            }

            $methods[$code] = $method;
        }

        return ['cash' => $methods['dinheiro'], 'electronic' => $methods['electronico']];
    }

    private function ensureCompany(): void
    {
        if (! Empresa::query()->exists()) {
            Empresa::factory()->create([
                'nome' => 'Empresa de Demonstração BaobabFac',
                'nif' => 'DEMO-EMPRESA-001',
                'endereco' => 'Luanda, Angola',
                'email' => 'empresa@demo.baobafac.test',
                'telefone' => '923000001',
            ]);
        }
    }

    /**
     * @param  list<User>  $cashiers
     * @param  list<int>  $customerIds
     * @param  list<Produtos>  $products
     * @param  array{cash: MetodoPagamento, electronic: MetodoPagamento}  $methods
     */
    private function createSales(array $cashiers, array $customerIds, array $products, array $methods): void
    {
        $sales = app(VendaServices::class);
        $items = app(VendaItemServices::class);
        $invoices = app(FacturaServices::class);
        $payments = app(PagamentoService::class);
        $saleableProducts = array_slice($products, 0, 35);
        $baseDate = Carbon::now();

        for ($index = 0; $index < 60; $index++) {
            Carbon::setTestNow($baseDate->copy()->subDays(($index * 3) % 181)->setTime(9 + ($index % 8), 0));
            Auth::login($cashiers[$index % count($cashiers)]);

            $sale = $sales->create([
                'cliente_id' => $customerIds[$index % count($customerIds)],
            ]);

            $itemCount = 2 + ($index % 4);
            $selectedProducts = collect($saleableProducts)->shuffle()->take($itemCount);

            foreach ($selectedProducts as $product) {
                $items->create([
                    'venda_id' => $sale->id,
                    'produto_id' => $product->id,
                    'quantidade' => 1 + ($index % 3),
                    'desconto' => $index % 10 === 0 ? '5.00' : '0.00',
                ]);
            }

            if ($index < 44) {
                $sales->concluirVenda($sale->id);
                $invoices->create($sale->id);
                $this->createPayment($payments, $sale->id, $sale->fresh(), $methods, $index);
            } elseif ($index >= 52) {
                $sales->update($sale->id, ['estado' => 'cancelada']);
            }
        }
    }

    /**
     * @param  array{cash: MetodoPagamento, electronic: MetodoPagamento}  $methods
     */
    private function createPayment(
        PagamentoService $service,
        int $saleId,
        vendas $sale,
        array $methods,
        int $index
    ): void {
        $total = (string) $sale->total;
        $scenario = $index % 5;

        if ($scenario === 0) {
            $service->create($saleId, [
                'metodo_pagamento_id' => $methods['cash']->id,
                'valor' => $this->addAmount($total, 100),
                'referencia' => sprintf('DEMO-CASH-%03d', $index + 1),
            ]);

            return;
        }

        $payment = $service->create($saleId, [
            'metodo_pagamento_id' => $methods['electronic']->id,
            'valor' => $scenario === 2 ? $this->halfAmount($total) : $total,
            'referencia' => sprintf('DEMO-ELECTRONIC-%03d', $index + 1),
        ]);

        if ($scenario === 1 || $scenario === 2) {
            $service->confirm($payment->id);
        } elseif ($scenario === 4) {
            $service->cancel($payment->id);
        }
    }

    private function halfAmount(string $amount): string
    {
        $cents = (int) round((float) $amount * 100);

        return number_format(intdiv($cents, 2) / 100, 2, '.', '');
    }

    private function addAmount(string $amount, int $extra): string
    {
        $cents = (int) round((float) $amount * 100) + ($extra * 100);

        return number_format($cents / 100, 2, '.', '');
    }
}
