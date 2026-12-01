# BaobaFac

API REST para gestão comercial, com módulos de utilizadores, produtos, stock, vendas, pagamentos, facturas, auditoria e relatórios.

## Tecnologias e pré-requisitos

- PHP `^8.3` e Composer;
- Laravel `^13.0`;
- MySQL/MariaDB para a configuração de desenvolvimento fornecida (`.env.example`). A configuração Laravel também inclui SQLite, PostgreSQL e SQL Server;
- Node.js `22+` e npm para gerar PDFs de relatórios e compilar recursos frontend. Consulte [Relatórios](docs/relatorios-tecnico.md) para os requisitos do Chromium/Puppeteer.

O projecto usa Laravel Sanctum para tokens, Spatie Laravel Permission para papéis e L5 Swagger para a documentação OpenAPI.

## Instalação e execução

1. Clone o repositório e instale as dependências PHP:

   ```bash
   git clone https://github.com/mb-inefop/BaobaFAC.git
   cd BaobaFAC
   composer install
   ```

2. Crie o ficheiro de ambiente e gere a chave da aplicação:

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   No Windows PowerShell, use `Copy-Item .env.example .env`. Edite o `.env` com o URL da aplicação e as definições da base de dados. O servidor MySQL/MariaDB e a base de dados têm de existir antes de continuar. Substitua valores de exemplo pelas suas próprias definições; não reutilize credenciais de exemplo nem publique o `.env`.

3. Crie as tabelas:

   ```bash
   php artisan migrate
   ```

   As migrations criam as tabelas da aplicação, tokens Sanctum, papéis/permissões e filas. Este comando não insere dados iniciais.

4. Crie os papéis e o primeiro administrador:

   ```bash
   php artisan db:seed --class='Database\Seeders\RolePermissionSeeder'
   php artisan tinker
   ```

   No Tinker, crie uma conta com dados próprios e atribua-lhe o papel:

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

   Substitua todos os valores de exemplo e escolha uma senha forte. Consulte [Seeders e administrador inicial](docs/dados-demonstracao.md) para detalhes. Não há contas de administrador pré-configuradas.

5. Inicie o servidor:

   ```bash
   php artisan serve
   ```

   A API fica disponível em `http://127.0.0.1:8000/api/v1`.

## Autenticação Sanctum

Envie `POST /api/v1/login` com as credenciais de um utilizador existente. Use o token recebido nas rotas autenticadas:

```http
Authorization: Bearer <TOKEN>
```

Por exemplo, consulte a sessão actual com `GET /api/v1/me`. As permissões adicionais dependem do papel associado ao utilizador. Consulte [API e autenticação](docs/api.md) para os grupos de rotas e as limitações conhecidas do fluxo de recuperação de palavra-passe.

## Swagger / OpenAPI

Com o servidor em execução, abra [http://127.0.0.1:8000/api/documentation](http://127.0.0.1:8000/api/documentation). Para regenerar a especificação:

```bash
php artisan l5-swagger:generate
```

A especificação é gerada em `storage/api-docs`. Nem todas as rotas estão necessariamente descritas no Swagger; para o catálogo completo, consulte [routes/api.php](routes/api.php).

## Testes

```bash
php artisan test
```

O PHPUnit está configurado para executar os testes com SQLite em memória, sem depender da base de dados configurada no `.env`.

## Documentação adicional

- [API, autenticação e permissões](docs/api.md)
- [Seeders e administrador inicial](docs/dados-demonstracao.md)
- [Relatórios PDF e requisitos do ambiente](docs/relatorios-tecnico.md)
- [Arquitectura e processamento em fila](docs/arquitetura.md)
