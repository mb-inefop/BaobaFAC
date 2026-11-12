<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RelatorioTest extends TestCase
{
    use RefreshDatabase;

    protected function makeManager(): User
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

    public function test_dashboard_returns_zeroed_summary_when_no_data_exists(): void
    {
        $user = $this->makeManager();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/relatorios/dashboard?periodo=mensal')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.relatorio', 'dashboard')
            ->assertJsonPath('data.indicadores.quantidade_vendas_concluidas', 0)
            ->assertJsonPath('data.indicadores.valor_total_vendas_concluidas', 0)
            ->assertJsonPath('data.indicadores.total_clientes_registados', 0);
    }

    public function test_sales_report_returns_expected_structure(): void
    {
        $user = $this->makeManager();
        Sanctum::actingAs($user);

        $this->getJson('/api/v1/relatorios/vendas?periodo=mensal')
            ->assertOk()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.relatorio', 'vendas')
            ->assertJsonPath('data.indicadores.quantidade_vendas_concluidas', 0)
            ->assertJsonPath('data.detalhes.produtos_mais_vendidos', []);
    }
}
