<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\UnidadeMedida;
use App\Models\User;
use App\Models\VendaItem;
use App\Models\vendas;
use App\Services\UserServices;
use App\Services\VendaItemServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class VendaItemServiceLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_venda_items_use_the_service_and_keep_venda_and_product_relationships(): void
    {
        $this->authenticateAsCashier();
        $authorizer = $this->createUserWithRole('gerente');
        $credential = app(UserServices::class)->emitAuthorizationCredential($authorizer->id)['credencial'];

        $categoria = Categoria::create(['nome' => 'Categoria teste']);
        $unidade = UnidadeMedida::create(['nome' => 'Unidade teste', 'sigla' => 'ut']);
        $produto = Produtos::create([
            'nome' => 'Produto teste',
            'descrição' => 'Descrição de teste',
            'codigo_produto' => 'PROD-TESTE-001',
            'preço_compra' => 80.00,
            'preço_venda' => 100.00,
            'id_categoria' => $categoria->id,
            'IVA' => 14.00,
            'id_unidade' => $unidade->id,
        ]);
        Stock::create([
            'produto_id' => $produto->id,
            'quantidade' => 20,
        ]);
        vendas::create([
            'codigo_venda' => 'VEN-TESTE-ANTERIOR',
            'subtotal' => 0,
            'total' => 0,
        ]);
        $venda = vendas::create([
            'codigo_venda' => 'VEN-TESTE-001',
            'subtotal' => 0,
            'total' => 0,
        ]);

        $service = app(VendaItemServices::class);
        $vendaItem = $service->create([
            'venda_id' => $venda->id,
            'produto_id' => $produto->id,
            'quantidade' => 2,
            'desconto' => 0,
        ]);

        $this->assertInstanceOf(VendaItem::class, $vendaItem);
        $this->assertSame('100.00', $vendaItem->preco_unitario);
        $this->assertSame('14.00', $vendaItem->taxa_iva);
        $this->assertSame('28.00', $vendaItem->valor_iva);
        $this->assertSame('200.00', $vendaItem->subtotal);
        $this->assertSame('228.00', $vendaItem->total);
        $this->assertSame($venda->id, $vendaItem->venda->id);
        $this->assertSame($produto->id, $vendaItem->produto->id);
        $this->assertSame($vendaItem->id, $venda->itens()->firstOrFail()->id);
        $this->assertSame($vendaItem->id, $produto->itens_venda()->firstOrFail()->id);
        $this->assertTrue($service->getAll()->contains('id', $vendaItem->id));
        $this->assertSame('200.00', $venda->fresh()->subtotal);
        $this->assertSame('228.00', $venda->fresh()->total);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade' => 20,
            'quantidade_reservada' => 2,
        ]);

        $produto->update(['preço_venda' => 120, 'IVA' => 20]);
        $this->assertSame('100.00', $vendaItem->fresh()->preco_unitario);
        $this->assertSame('14.00', $vendaItem->fresh()->taxa_iva);

        $updatedItem = $service->update($vendaItem->id, ['quantidade' => 3]);
        $this->assertSame(3, $updatedItem->quantidade);
        $this->assertSame('360.00', $updatedItem->subtotal);
        $this->assertSame('72.00', $updatedItem->valor_iva);
        $this->assertSame('432.00', $updatedItem->total);
        $this->assertSame('360.00', $venda->fresh()->subtotal);
        $this->assertSame('432.00', $venda->fresh()->total);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade_reservada' => 3,
        ]);

        $this->deleteJson("/api/v1/venda-itens/{$venda->id}", [
            'id' => $produto->id,
            'quantidade' => 1,
            'credencial' => $credential,
            'motivo' => 'Redução da quantidade',
        ])->assertOk()
            ->assertJsonPath('data.venda_id', $venda->id)
            ->assertJsonPath('data.produto_id', $produto->id)
            ->assertJsonPath('data.quantidade_removida', 1)
            ->assertJsonPath('data.quantidade_restante', 2);

        $this->assertSame(2, $vendaItem->fresh()->quantidade);
        $this->assertSame('240.00', $venda->fresh()->subtotal);
        $this->assertSame('288.00', $venda->fresh()->total);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade_reservada' => 2,
        ]);

        $deleted = $service->delete($venda->id, $produto->id, $credential, null, 'Teste de libertação');
        $this->assertSame($vendaItem->id, $deleted['item_id']);
        $this->assertDatabaseMissing('venda_itens', ['id' => $vendaItem->id]);
        $this->assertSame('0.00', $venda->fresh()->subtotal);
        $this->assertSame('0.00', $venda->fresh()->total);
        $this->assertDatabaseHas('stocks', [
            'id' => $stock->id,
            'quantidade_reservada' => 0,
        ]);
    }

    private function authenticateAsCashier(): void
    {
        Sanctum::actingAs($this->createUserWithRole('caixa'));
    }

    private function createUserWithRole(string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::create([
            'name' => ucfirst($role).' de teste',
            'email' => $role.'-'.uniqid().'@example.com',
            'BI' => 'BI-'.uniqid(),
            'telefone' => '927727277',
            'password' => 'senha-segura',
            'estado' => 'Activo',
        ]);
        $user->assignRole($role);

        return $user;
    }
}
