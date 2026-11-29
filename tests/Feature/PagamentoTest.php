<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\MetodoPagamento;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\vendas;
use App\Services\VendaItemServices;
use App\Services\VendaServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PagamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_cash_payment_is_confirmed_and_electronic_payment_remains_pending(): void
    {
        $user = $this->authenticateAsCashier();
        $venda = $this->createSale('100.00');
        $dinheiro = $this->createMetodo('dinheiro');
        $electronico = $this->createMetodo('electronico');

        $cashResponse = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $dinheiro->id,
            'valor' => '25.50',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'confirmado')
            ->assertJsonPath('pagamento.valor_recebido', '25.50')
            ->assertJsonPath('pagamento.troco', '0.00')
            ->assertJsonPath('pagamento.confirmado_por', $user->id);

        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $electronico->id,
            'valor' => '30.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'pendente')
            ->assertJsonPath('pagamento.confirmado_por', null);

        $this->patchJson('/api/v1/venda-itens/'.$venda->itens()->value('id'), [
            'quantidade' => 2,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('venda_id');

        $this->getJson("/api/v1/vendas/{$venda->id}/situacao-financeira")
            ->assertOk()
            ->assertJsonPath('situacao_financeira.valor_total', '100.00')
            ->assertJsonPath('situacao_financeira.valor_recebido', '25.50')
            ->assertJsonPath('situacao_financeira.valor_em_divida', '74.50')
            ->assertJsonPath('situacao_financeira.estado_financeiro', 'parcial');

        $this->assertDatabaseHas('pagamentos', [
            'id' => $cashResponse->json('pagamento.id'),
            'registrado_por' => $user->id,
            'confirmado_por' => $user->id,
        ]);
        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);
        $this->assertDatabaseHas('stocks', [
            'produto_id' => $venda->itens()->value('produto_id'),
            'quantidade' => 20,
            'quantidade_reservada' => 1,
        ]);
        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_electronic_payment_can_be_registered_as_the_first_payment_for_a_sale(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale('100.00');
        $electronico = $this->createMetodo('electronico');

        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $electronico->id,
            'valor' => '30.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'pendente')
            ->assertJsonPath('pagamento.metodo_pagamento_id', $electronico->id);
    }

    public function test_cash_payment_persists_change_and_uses_method_code_not_fixed_id(): void
    {
        $this->authenticateAsCashier();
        $electronico = $this->createMetodo('electronico');
        $dinheiro = $this->createMetodo('dinheiro');
        $venda = $this->createSale('100.00');

        $this->assertSame(1, $electronico->id);
        $this->assertSame(2, $dinheiro->id);

        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $electronico->id,
            'valor' => '120.00',
        ])->assertUnprocessable();

        $response = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $dinheiro->id,
            'valor' => '120.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.valor', '100.00')
            ->assertJsonPath('pagamento.valor_recebido', '120.00')
            ->assertJsonPath('pagamento.troco', '20.00')
            ->assertJsonPath('pagamento.estado', 'confirmado');

        $this->assertDatabaseHas('pagamentos', [
            'id' => $response->json('pagamento.id'),
            'valor' => '100.00',
            'valor_recebido' => '120.00',
            'troco' => '20.00',
        ]);
    }

    public function test_electronic_payment_can_be_confirmed_using_its_payment_id(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale('100.00');
        $electronico = $this->createMetodo('electronico');

        $pagamentoId = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $electronico->id,
            'valor' => '30.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'pendente')
            ->json('pagamento.id');

        $this->postJson("/api/v1/pagamentos/{$pagamentoId}/confirmar")
            ->assertOk()
            ->assertJsonPath('pagamento.id', $pagamentoId)
            ->assertJsonPath('pagamento.estado', 'confirmado');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);
    }

    public function test_payment_completion_is_only_allowed_after_full_confirmation(): void
    {
        $this->authenticateAsCashier();
        $metodo = $this->createMetodo('dinheiro');
        $venda = $this->createSale('100.00');

        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '60.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'confirmado');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);

        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '40.00',
        ])->assertCreated();

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'concluida',
        ]);
        $this->assertDatabaseCount('facturas', 1);
        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '1.00',
        ])->assertUnprocessable();
    }

    public function test_final_electronic_confirmation_converts_reservation_and_emits_invoice_once(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale('100.00');
        $cash = $this->createMetodo('dinheiro');
        $electronico = $this->createMetodo('electronico');

        $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $cash->id,
            'valor' => '40.00',
        ])->assertCreated();

        $paymentId = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $electronico->id,
            'valor' => '60.00',
        ])->assertCreated()
            ->assertJsonPath('pagamento.estado', 'pendente')
            ->json('pagamento.id');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'pendente',
        ]);
        $this->assertDatabaseHas('stocks', [
            'produto_id' => $venda->itens()->value('produto_id'),
            'quantidade' => 20,
            'quantidade_reservada' => 1,
        ]);
        $this->assertDatabaseCount('facturas', 0);

        $this->postJson("/api/v1/pagamentos/{$paymentId}/confirmar")
            ->assertOk()
            ->assertJsonPath('pagamento.estado', 'confirmado');

        $this->assertDatabaseHas('vendas', [
            'id' => $venda->id,
            'estado' => 'concluida',
        ]);
        $this->assertDatabaseHas('stocks', [
            'produto_id' => $venda->itens()->value('produto_id'),
            'quantidade' => 19,
            'quantidade_reservada' => 0,
        ]);
        $this->assertDatabaseCount('stock_movements', 1);
        $this->assertDatabaseCount('facturas', 1);
        $this->assertDatabaseCount('factura_itens', 1);
    }

    public function test_pending_payment_cannot_be_confirmed_if_it_would_overpay_sale(): void
    {
        $this->authenticateAsCashier();
        $venda = $this->createSale('100.00');
        $metodo = $this->createMetodo('electronico');

        $first = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '70.00',
        ])->assertCreated()->json('pagamento.id');
        $second = $this->postJson("/api/v1/vendas/{$venda->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '50.00',
        ])->assertCreated()->json('pagamento.id');

        $this->postJson("/api/v1/pagamentos/{$first}/confirmar")
            ->assertOk()
            ->assertJsonPath('pagamento.estado', 'confirmado');
        $this->postJson("/api/v1/pagamentos/{$second}/confirmar")
            ->assertUnprocessable();

        $this->getJson("/api/v1/vendas/{$venda->id}/situacao-financeira")
            ->assertJsonPath('situacao_financeira.valor_recebido', '70.00')
            ->assertJsonPath('situacao_financeira.valor_em_divida', '30.00');
    }

    public function test_payment_methods_can_be_managed_and_listed(): void
    {
        $this->authenticateAsAdmin();

        $this->postJson('/api/v1/metodos-pagamento', [
            'nome' => 'Transferência',
            'codigo' => 'transferencia',
            'estado' => 'activo',
        ])->assertCreated()
            ->assertJsonPath('metodo_pagamento.codigo', 'transferencia');

        $metodo = MetodoPagamento::query()->where('codigo', 'transferencia')->firstOrFail();
        $this->patchJson("/api/v1/metodos-pagamento/{$metodo->id}", [
            'estado' => 'inactivo',
        ])->assertOk()
            ->assertJsonPath('metodo_pagamento.estado', 'inactivo');

        $this->getJson('/api/v1/metodos-pagamento')
            ->assertOk()
            ->assertJsonFragment(['codigo' => 'transferencia', 'estado' => 'inactivo']);
    }

    private function authenticateAsCashier(): User
    {
        $user = $this->createUser();
        $user->assignRole(Role::findOrCreate('caixa', 'web'));
        Sanctum::actingAs($user);

        return $user;
    }

    private function authenticateAsAdmin(): User
    {
        $user = $this->createUser();
        $user->assignRole(Role::findOrCreate('admin', 'web'));
        Sanctum::actingAs($user);

        return $user;
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Utilizador de teste',
            'email' => uniqid('pagamento-').'@example.com',
            'BI' => uniqid(),
            'password' => 'senha-segura',
        ]);
    }

    private function createMetodo(string $codigo): MetodoPagamento
    {
        return MetodoPagamento::create([
            'nome' => ucfirst($codigo),
            'codigo' => $codigo,
            'estado' => 'activo',
        ]);
    }

    private function createSale(string $total): vendas
    {
        $this->ensureCompany();
        $categoria = Categoria::create(['nome' => 'Categoria '.uniqid()]);
        $unidade = UnidadeMedida::create([
            'nome' => 'Unidade '.uniqid(),
            'sigla' => 'u'.substr(uniqid(), 0, 5),
        ]);
        $produto = Produtos::create([
            'nome' => 'Produto '.uniqid(),
            'descrição' => 'Produto de teste',
            'codigo_produto' => 'PROD-'.uniqid(),
            'preço_compra' => '0.00',
            'preço_venda' => $total,
            'id_categoria' => $categoria->id,
            'IVA' => '0.00',
            'id_unidade' => $unidade->id,
            'estado' => 'activo',
        ]);
        Stock::create([
            'produto_id' => $produto->id,
            'quantidade' => 20,
        ]);

        $venda = app(VendaServices::class)->create([]);
        app(VendaItemServices::class)->create([
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => 1,
        ]);

        return $venda->fresh();
    }

    private function ensureCompany(): void
    {
        if (! Empresa::query()->exists()) {
            Empresa::create([
                'nome' => 'Empresa de teste',
                'nif' => 'NIF-'.uniqid(),
                'endereco' => 'Luanda',
            ]);
        }
    }
}
