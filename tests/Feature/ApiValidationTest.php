<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_resource_requests_reject_invalid_values_and_references(): void
    {
        $user = User::create([
            'name' => 'Utilizador de teste',
            'email' => 'teste@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/v1/categorias', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nome');

        $this->postJson('/api/v1/stocks', ['quantidade' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantidade');

        $this->postJson('/api/v1/clientes', [
            'nome' => 'Cliente válido',
            'nif' => '500000001',
        ])->assertOk();

        $this->postJson('/api/v1/clientes', [
            'nome' => 'Cliente duplicado',
            'nif' => '500000001',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('nif');

        $this->postJson('/api/v1/unidades-medidas', [
            'nome' => 'Unidade válida',
            'sigla' => 'uv',
        ])->assertOk();

        $this->postJson('/api/v1/unidades-medidas', [
            'nome' => 'Unidade duplicada',
            'sigla' => 'uv',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('sigla');

        $this->postJson('/api/v1/produtos', [
            'nome' => 'Produto inválido',
            'descrição' => 'Referências inexistentes',
            'codigo_produto' => 'INVALIDO-001',
            'preço_compra' => 10.25,
            'preço_venda' => 15.50,
            'id_categoria' => 999999,
            'IVA' => 14,
            'id_unidade' => 999999,
            'id_stock' => 999999,
            'min_stock' => 0,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'id_categoria',
                'id_unidade',
                'id_stock',
            ]);

        $this->assertDatabaseMissing('produtos', ['codigo_produto' => 'INVALIDO-001']);
    }
}
