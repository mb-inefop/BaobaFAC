<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClienteControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_manage_clientes(): void
    {
        $user = User::create([
            'name' => 'Utilizador de teste',
            'email' => 'teste@example.com',
            'BI' => '0092772LA010',
            'telefone' => 927727277,
            'password' => 'senha-segura',
        ]);

        Sanctum::actingAs($user);

        $payload = [
            'nome' => 'Cliente de teste',
            'nif' => '500000001',
            'telefone' => '937483777',
            'email' => 'cliente@example.com',
            'Localização' => 'Talatona',
            'tipo' => 'empresa',
            'estado' => 'Activo',
        ];

        $response = $this->postJson('/api/v1/clientes', $payload)
            ->assertOk()
            ->assertJsonPath('cliente.nome', 'Cliente de teste')
            ->assertJsonPath('cliente.Localização', 'Talatona');

        $clienteId = $response->json('cliente.id');

        $this->getJson('/api/v1/clientes')
            ->assertOk()
            ->assertJsonPath('clientes.0.id', $clienteId);

        $this->getJson("/api/v1/clientes/{$clienteId}")
            ->assertOk()
            ->assertJsonPath('cliente.id', $clienteId);

        $this->putJson("/api/v1/clientes/{$clienteId}", ['nome' => 'Cliente actualizado'])
            ->assertOk()
            ->assertJsonPath('cliente.nome', 'Cliente actualizado');

        $this->patchJson("/api/v1/clientes/{$clienteId}", ['estado' => 'Inactivo'])
            ->assertOk()
            ->assertJsonPath('cliente.estado', 'Inactivo');

        $this->putJson('/api/v1/clientes/999999', ['nome' => 'Cliente inexistente'])
            ->assertNotFound()
            ->assertJsonPath('status', false);

        $this->deleteJson('/api/v1/clientes/999999')
            ->assertNotFound()
            ->assertJsonPath('status', false);

        $this->deleteJson("/api/v1/clientes/{$clienteId}")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('clientes', ['id' => $clienteId]);
    }
}
