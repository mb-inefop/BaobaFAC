<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserEmailValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_must_be_unique_but_the_current_users_email_is_allowed_on_update(): void
    {
        $user = User::create([
            'name' => 'Utilizador actual',
            'email' => 'actual@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);

        $otherUser = User::create([
            'name' => 'Outro utilizador',
            'email' => 'outro@example.com',
            'BI' => '0092773LA010',
            'telefone' => '927727278',
            'password' => 'senha-segura',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/v1/users/{$user->id}", ['email' => $user->email])
            ->assertOk()
            ->assertJsonPath('user.email', $user->email);

        $this->putJson("/api/v1/users/{$user->id}", ['email' => $otherUser->email])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Este email já está registado.');

        $this->postJson('/api/v1/users', [
            'name' => 'Novo utilizador',
            'email' => $user->email,
            'BI' => '0092774LA010',
            'telefone' => '927727279',
            'password' => 'senha-segura',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Este email já está registado.');
    }

    public function test_bi_must_be_unique_but_the_current_users_bi_is_allowed_on_update(): void
    {
        $user = User::create([
            'name' => 'Utilizador actual',
            'email' => 'actual@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);

        $otherUser = User::create([
            'name' => 'Outro utilizador',
            'email' => 'outro@example.com',
            'BI' => '0092773LA010',
            'telefone' => '927727278',
            'password' => 'senha-segura',
        ]);

        Sanctum::actingAs($user);

        $this->putJson("/api/v1/users/{$user->id}", ['BI' => $user->BI])
            ->assertOk()
            ->assertJsonPath('user.BI', $user->BI);

        $this->putJson("/api/v1/users/{$user->id}", ['BI' => $otherUser->BI])
            ->assertUnprocessable()
            ->assertJsonPath('errors.BI.0', 'Este BI já está registado.');
    }

    public function test_user_routes_support_the_complete_crud_flow(): void
    {
        $authenticatedUser = User::create([
            'name' => 'Utilizador autenticado',
            'email' => 'autenticado@example.com',
            'BI' => '0092775LA010',
            'telefone' => '927727280',
            'password' => 'senha-segura',
        ]);

        Sanctum::actingAs($authenticatedUser);

        $userId = $this->postJson('/api/v1/users', [
            'name' => 'Utilizador CRUD',
            'email' => 'crud@example.com',
            'BI' => '0092776LA010',
            'telefone' => '927727281',
            'password' => 'senha-segura',
        ])
            ->assertCreated()
            ->assertJsonPath('status', true)
            ->json('user.id');

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonPath('users.0.id', $userId);

        $this->getJson("/api/v1/users/{$userId}")
            ->assertOk()
            ->assertJsonPath('user.id', $userId);

        $this->putJson("/api/v1/users/{$userId}", ['name' => 'Nome PUT'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nome PUT');

        $this->patchJson("/api/v1/users/{$userId}", ['name' => 'Nome PATCH'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Nome PATCH');

        $this->deleteJson("/api/v1/users/{$userId}")
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('users', ['id' => $userId]);
    }

    public function test_updating_a_nonexistent_user_returns_a_clean_not_found_response(): void
    {
        $user = User::create([
            'name' => 'Utilizador autenticado',
            'email' => 'autenticado@example.com',
            'BI' => '0092775LA010',
            'telefone' => '927727280',
            'password' => 'senha-segura',
        ]);

        Sanctum::actingAs($user);

        $this->putJson('/api/v1/users/999999', [
            'name' => 'Anderson Brain',
            'email' => 'anderson.brain@example.com',
            'BI' => '0018872LN222',
            'telefone' => 921422193,
            'role' => 'Caixa',
            'estado' => 'Activo',
            'password' => '12345678',
        ])
            ->assertNotFound()
            ->assertExactJson([
                'status' => false,
                'message' => 'O recurso solicitado não foi encontrado.',
            ]);
    }
}
