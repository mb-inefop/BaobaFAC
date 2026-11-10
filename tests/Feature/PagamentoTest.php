<?php

namespace Tests\Feature;

use App\Models\MetodoPagamento;
use App\Models\User;
use App\Models\vendas;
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
    }

    public function test_payments_are_only_allowed_for_completed_sales_and_must_not_exceed_balance(): void
    {
        $this->authenticateAsCashier();
        $metodo = $this->createMetodo('dinheiro');
        $pendente = $this->createSale('100.00', 'pendente');

        $this->postJson("/api/v1/vendas/{$pendente->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '10.00',
        ])->assertUnprocessable();

        $concluida = $this->createSale('100.00');
        $this->postJson("/api/v1/vendas/{$concluida->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '60.00',
        ])->assertCreated();

        $this->postJson("/api/v1/vendas/{$concluida->id}/pagamentos", [
            'metodo_pagamento_id' => $metodo->id,
            'valor' => '40.01',
        ])->assertUnprocessable();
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

    private function createSale(string $total, string $estado = 'concluida'): vendas
    {
        return vendas::create([
            'codigo_venda' => 'VEN-'.uniqid(),
            'total' => $total,
            'estado' => $estado,
        ]);
    }
}
