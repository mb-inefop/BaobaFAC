# Seeders e administrador inicial

## Migrations e seeders

Execute as migrations antes de semear a base de dados:

```bash
php artisan migrate
```

O `DatabaseSeeder` chama `EmpresaSeeder`, `UserSeeder`, `UnidadeMedidaSeeder`, `CategoriaSeeder`, `ProdutoSeeder`, `StockSeeder` e `MetodoPagamentoSeeder`. Não chama `RolePermissionSeeder`; os utilizadores criados por `UserSeeder` não recebem o papel `admin`. O seeder de utilizadores contém dados de desenvolvimento e não deve ser usado como mecanismo de criação de uma conta administrativa.

`RolePermissionSeeder` pode ser executado separadamente para criar os papéis `admin`, `gerente` e `caixa`, além das permissões configuradas:

```bash
php artisan db:seed --class='Database\Seeders\RolePermissionSeeder'
```

Não existe actualmente um seeder de demonstração nem uma conta administrativa pré-configurada.

## Criar o primeiro administrador

Depois das migrations e de criar os papéis, abra o Tinker:

```bash
php artisan tinker
```

Crie uma conta com um email e identificador únicos, defina uma senha forte e atribua o papel `admin`:

```php
$user = \App\Models\User::create([
    'name' => 'Nome do administrador',
    'email' => 'admin@exemplo.local',
    'BI' => 'IDENTIFICADOR_UNICO',
    'password' => 'DEFINA_UMA_SENHA_FORTE',
    'estado' => 'Activo',
]);
$user->assignRole('admin');
```

Substitua todos os valores de exemplo por valores próprios. O atributo `password` é convertido para hash pelo modelo. Após criar a conta, autentique-se em `POST /api/v1/login` com o email e a senha escolhidos. Consulte [API e autenticação](api.md) para usar o token Sanctum.

O `DatabaseSeeder` e o `RolePermissionSeeder` não são um procedimento de bootstrap de produção: reveja a configuração e estabeleça um processo administrativo seguro antes de os executar num ambiente partilhado.
