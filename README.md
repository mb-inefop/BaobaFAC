# BaobaFac API

![BaobaFac API](resources/assets/BaobaFac_API.png)

API REST desenvolvida em Laravel para gestão comercial, com funcionalidades de gestão de utilizadores, produtos, stock, vendas, pagamentos, facturas, auditoria e relatórios.

## Tecnologias

- PHP 8.3+
- Laravel 13
- MySQL / MariaDB
- Laravel Sanctum
- Spatie Laravel Permission
- L5 Swagger
- Node.js 22+ (funcionalidades que dependem de recursos frontend e geração de relatórios PDF)

## Pré-requisitos

Antes de começar, certifique-se de que tem instalado:

- PHP 8.3 ou superior;
- Composer;
- MySQL ou MariaDB;
- Node.js 22+ e npm, quando necessários.

## Instalação

### 1. Clonar o repositório

```bash
git clone https://github.com/mb-inefop/BaobaFAC.git
cd BaobaFAC
```

### 2. Instalar as dependências

```bash
composer install
```

### 3. Configurar o ambiente

```bash
cp .env.example .env
php artisan key:generate
```

No Windows PowerShell:

```powershell
Copy-Item .env.example .env
```

Configure o ficheiro `.env`, especialmente as seguintes variáveis:

```env
APP_NAME=BaobaFac
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=BaobaFAC
DB_USERNAME=root
DB_PASSWORD=
```

Crie previamente a base de dados no MySQL/MariaDB.

**Nota:** Não partilhe o ficheiro `.env` nem publique credenciais reais.

### 4. Executar as migrations e seeders

```bash
php artisan migrate
php artisan db:seed
```

Este processo prepara a estrutura da base de dados e executa os dados iniciais definidos pelos seeders.

### 5. Gerar a documentação da API

```bash
php artisan l5-swagger:generate
```

### 6. Iniciar a aplicação

```bash
php artisan serve
```

A API estará disponível em:

```text
http://127.0.0.1:8000
```

## Documentação da API

O projecto utiliza Swagger/OpenAPI para documentar os endpoints disponíveis.

Após iniciar a aplicação, aceda a:

```text
http://127.0.0.1:8000/api/documentation
```

## Autenticação

A autenticação é realizada através do Laravel Sanctum.

Após iniciar sessão com credenciais válidas, a API devolve um token que deve ser enviado nas requisições protegidas:

```http
Authorization: Bearer SEU_TOKEN
```

O acesso aos recursos é controlado através de papéis de utilizador:

- `admin`
- `gerente`
- `caixa`

## Principais módulos

| Módulo | Descrição |
|---|---|
| Utilizadores | Gestão de contas e acessos. |
| Empresa | Gestão dos dados da empresa. |
| Categorias | Organização dos produtos. |
| Produtos | Gestão do catálogo de produtos. |
| Clientes | Registo e gestão de clientes. |
| Stock | Controlo de existências. |
| Movimentos de stock | Registo de entradas, saídas e ajustes. |
| Vendas | Gestão de operações comerciais. |
| Pagamentos | Registo e gestão de pagamentos. |
| Facturas | Emissão e gestão documental. |
| Auditoria | Registo e consulta de actividades. |
| Relatórios | Consulta e geração de relatórios. |

## Testes

Para executar os testes automatizados:

```bash
php artisan test
```

## Estrutura da arquitectura

O projecto utiliza uma organização em camadas para separar responsabilidades:

```text
Request
   ↓
Controller
   ↓
Service
   ↓
Repository
   ↓
Model / Database
```

- **Controllers:** recebem e encaminham as requisições HTTP.
- **Services:** concentram as regras de negócio.
- **Repositories:** gerem as operações de persistência.
- **Models:** representam as entidades e relações da base de dados.

## Documentação complementar

Informações técnicas adicionais encontram-se na pasta `docs/`.

Consulte essa documentação para obter detalhes sobre instalação, arquitectura, endpoints, relatórios e outras funcionalidades.

---

**BaobaFac API** — Sistema de gestão comercial.