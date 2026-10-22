<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $guard = 'web';

        // Limpar a cache antes de configurar as permissões
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        // 1. Criar as permissions
        $permissions = [
            // Utilizadores
            'users.view',
            'users.create',
            'users.update',
            'users.delete',
            // Empresa
            'clientes.view',
            'clientes.create',
            'clientes.update',
            // Categorias
            'categorias.view',
            'categorias.create',
            'categorias.update',
            'categorias.delete',

            // Produtos
            'produtos.view',
            'produtos.create',
            'produtos.update',
            'produtos.delete',

            // Clientes
            'clientes.view',
            'clientes.create',
            'clientes.update',
            'clientes.delete',
            // UnidadeMedida de medida
            'UnidadeMedida.view',
            'UnidadeMedida.create',
            'UnidadeMedida.update',
            'UnidadeMedida.delete',

            // Stock
            'stock.view',
            'stock.create',
            'stock.update',
            'stock.delete',

            //sctoksMOviments
            'stockMovement.view',
            'stockMovement.create'

            /*  // Vendas
             'vendas.view',
             'vendas.create',
             'vendas.cancel',

             Facturas
             'facturas.view',
             'facturas.create',
             'facturas.cancel',

             // Pagamentos
             'pagamentos.view',
             'pagamentos.create',

             // Relatórios e empresa
             'relatorios.view',
             'empresa.view',
             'empresa.update',*/
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => $guard,
            ]);
        }

        // 2. Criar as roles
        $Admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => $guard,
        ]);

        $Gerente = Role::firstOrCreate([
            'name' => 'gerente',
            'guard_name' => $guard,
        ]);

        $Caixa = Role::firstOrCreate([
            'name' => 'caixa',
            'guard_name' => $guard,
        ]);

        // 3. Associar permissions às roles

        // Admin recebe todas as permissions declaradas
        $Admin->syncPermissions($permissions);

        // Agente
        $Gerente->syncPermissions([
            'produtos.view',
            'categorias.view',
            'clientes.view',
            'clientes.create',
            'clientes.update',
            'stock.view',
            'stockMovement.view',
            /*'vendas.view',
            'vendas.create',
            'facturas.view',
            'facturas.create',*/ 
        ]);

        // Caixa
        $Caixa->syncPermissions([
               'produtos.view',
            'categorias.view',
            /*
            'facturas.view',
            'pagamentos.view',
            'pagamentos.create',*/
        ]);

        // Limpar a cache após as alterações
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
}
