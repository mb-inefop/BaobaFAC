<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_are_listed_with_each_users_roles(): void
    {
        Role::findOrCreate('admin', 'web');
        Role::findOrCreate('caixa', 'web');

        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);
        $admin->assignRole('admin');

        $cashier = User::create([
            'name' => 'Caixa',
            'email' => 'caixa@example.com',
            'BI' => '0092773LA010',
            'telefone' => '927727278',
            'password' => 'senha-segura',
        ]);
        $cashier->assignRole('caixa');

        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/users')
            ->assertOk()
            ->assertJsonCount(2, 'users')
            ->assertJsonPath('role.0.0', 'caixa')
            ->assertJsonPath('role.1.0', 'admin');
    }
}
