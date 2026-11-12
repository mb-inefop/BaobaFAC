# BaobaFac API

![Capa do BaobaFac API](https://github.com/Bartolomeu18/BaoabaFac/blob/main/resources/assets/BaobaFac_API.png?raw=true)

API REST em Laravel para gestão de dados comerciais, vendas, produtos e stock. O repositório contém autenticação por token, gestão de utilizadores e vários recursos de apoio à operação comercial. A API inclui operações para vendas e respectivos itens; a emissão de facturas, pagamentos e relatórios não está implementada.

> **Estado:** projecto em desenvolvimento. Consulte [Estado actual e próximos módulos](#estado-actual-e-próximos-módulos) antes de assumir que todos os fluxos estão prontos para produção.

## Índice

- [Tecnologias e pré-requisitos](#tecnologias-e-pré-requisitos)
- [Instalação e configuração local](#instalação-e-configuração-local)
- [Executar a aplicação](#executar-a-aplicação)
- [Autenticação e autorização](#autenticação-e-autorização)
- [Endpoints disponíveis](#endpoints-disponíveis)
- [Exemplos de utilização](#exemplos-de-utilização)
- [Documentação OpenAPI/Swagger](#documentação-openapiswagger)
- [Arquitectura](#arquitectura)
- [Filas e processamento assíncrono](#filas-e-processamento-assíncrono)
- [Testes automatizados](#testes-automatizados)
- [Estado actual e próximos módulos](#estado-actual-e-próximos-módulos)
- [Pontos a validar manualmente](#pontos-a-validar-manualmente)

## Tecnologias e pré-requisitos

Os requisitos abaixo reflectem o `composer.json` e a configuração da aplicação:

- PHP `^8.3`;
- Composer;
- uma base de dados compatível com a configuração Laravel do projecto. A configuração disponibiliza SQLite, MySQL/MariaDB e PostgreSQL; o `.env.example` está preparado para MySQL;
- Node.js e npm apenas se for necessário compilar os recursos frontend geridos pelo Vite.

O `composer.json` declara Laravel `^13.0`, Laravel Sanctum, Spatie Laravel Permission e L5 Swagger. As restrições do Composer indicam as versões compatíveis, não necessariamente as versões exactas instaladas em cada ambiente.

## Instalação e configuração local

Na raiz do repositório:

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Em PowerShell, a cópia do ficheiro pode ser feita com:

```powershell
Copy-Item .env.example .env
```

Edite o `.env` e configure, no mínimo:

| Variável | Utilização |
| --- | --- |
| `APP_URL` | URL local da aplicação |
| `APP_TIMEZONE` | Fuso horário da aplicação |
| `DB_CONNECTION` | Driver da base de dados seleccionado |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Ligação, quando utilizar MySQL/MariaDB ou PostgreSQL |
| `QUEUE_CONNECTION` | Driver das filas; o exemplo usa `database` |
| `MAIL_MAILER` e variáveis `MAIL_*` | Configuração de envio de email |

O `.env.example` define MySQL como ligação, mas a base de dados e o utilizador têm de existir e ser acessíveis antes da migração. Para SQLite, escolha `DB_CONNECTION=sqlite` e configure `DB_DATABASE` para o ficheiro local. Nunca publique o `.env` nem credenciais reais.

Execute as migrations:

```bash
php artisan migrate
```

As migrations criam, entre outras, as tabelas de utilizadores, empresas, clientes, categorias, unidades de medida, produtos, stocks, movimentos de stock, tokens Sanctum, permissões e filas.

### Seeders

`DatabaseSeeder` chama actualmente `UserSeeder`. Existe também um `RolePermissionSeeder`, mas ele não é chamado pelo seeder principal; `ClienteSeeder` está vazio. O `UserSeeder` contém dados de utilizadores de desenvolvimento e deve ser revisto antes de ser executado em qualquer ambiente partilhado ou de produção.

As rotas protegidas por papel dependem dos papéis `admin`, `gerente` e `caixa`. Confirme que os papéis e utilizadores necessários estão configurados no ambiente antes de testar essas rotas. Não são publicadas neste README credenciais de seed.

## Executar a aplicação

Inicie o servidor HTTP:

```bash
php artisan serve
```

O endereço local predefinido do servidor Artisan é `http://127.0.0.1:8000`; a base da API é `/api/v1`.

Se estiver a trabalhar nos recursos Vite, instale as dependências e compile-os:

```bash
npm install
npm run build
```

Estes passos frontend não são necessários para utilizar os endpoints da API.

## Autenticação e autorização

O login é feito em `POST /api/v1/login`. Com credenciais válidas, a API devolve um token Sanctum. Envie-o nas chamadas protegidas através do cabeçalho:

```http
Authorization: Bearer <TOKEN>
```

As rotas de login e recuperação de palavra-passe são públicas. As restantes rotas listadas abaixo exigem autenticação Sanctum e, conforme o recurso, um dos papéis indicados.

O alias `role` está registado no bootstrap da aplicação e é aplicado directamente nas rotas. Os papéis definidos no `RolePermissionSeeder` são `admin`, `gerente` e `caixa`. Embora o pacote de permissões e um conjunto de permissões estejam configurados, o controlo visível nas rotas desta API é baseado em papéis.

### Recuperação de palavra-passe: implementação parcial

Existem endpoints para pedir e executar uma redefinição de palavra-passe, mas o fluxo actual necessita de validação e correcções antes de ser considerado pronto para produção:

- para um email inexistente, `recuperar-senha` responde `404`, ao contrário da resposta uniforme indicada na anotação OpenAPI;
- o token de redefinição é incluído na resposta da API;
- o link gerado aponta para `127.0.0.1:8000`;
- o job de email usa actualmente um destinatário fixo no código, em vez do email da conta solicitante;
- a geração e o envio do email dependem de uma fila e de uma configuração de mail funcionais.

Por estes motivos, não utilize este fluxo como mecanismo de recuperação de contas em produção sem revisão.

## Endpoints disponíveis

Todas as rotas abaixo foram confirmadas em `routes/api.php` e no registo de rotas da aplicação. Os recursos protegidos exigem `auth:sanctum`.

### Autenticação

| Método | Endpoint | Acesso |
| --- | --- | --- |
| `POST` | `/api/v1/login` | Público |
| `POST` | `/api/v1/recuperar-senha` | Público; implementação parcial |
| `POST` | `/api/v1/redefinir-senha` | Público; implementação parcial |
| `GET` | `/api/v1/me` | Autenticado |
| `POST` | `/api/v1/logout` | Autenticado |
| `POST` | `/api/v1/refresh` | Autenticado |

### Recursos comerciais

| Recurso | Métodos e endpoints | Papéis exigidos |
| --- | --- | --- |
| Utilizadores | `GET /api/v1/users`, `POST /api/v1/users`, `GET /api/v1/users/{id}`, `PUT/PATCH /api/v1/users/{id}`, `DELETE /api/v1/users/{id}` | `admin` |
| Empresa | `POST /api/v1/empresa`, `GET /api/v1/empresa/{id}`, `PUT /api/v1/empresa/{id}` | `admin` |
| Categorias | `GET /api/v1/categorias`, `GET /api/v1/categorias/{categoria}`, `POST /api/v1/categorias`, `PUT/PATCH /api/v1/categorias/{categoria}`, `DELETE /api/v1/categorias/{categoria}` | Leitura: `admin`, `gerente`, `caixa`; escrita: `admin` |
| Categorias (compatibilidade) | Os mesmos métodos em `/api/v1/categoria` e `/api/v1/categoria/{categoria}` | Igual a categorias |
| Produtos | `GET /api/v1/produtos`, `GET /api/v1/produtos/{produto}`, `POST /api/v1/produtos`, `PUT/PATCH /api/v1/produtos/{produto}`, `DELETE /api/v1/produtos/{produto}` | Leitura: `admin`, `gerente`, `caixa`; escrita: `admin` |
| Clientes | `GET /api/v1/clientes`, `GET /api/v1/clientes/{cliente}`, `POST /api/v1/clientes`, `PUT/PATCH /api/v1/clientes/{cliente}`, `DELETE /api/v1/clientes/{cliente}` | Leitura e criação/edição: `admin`, `gerente`; eliminação: `admin` |
| Stocks | `GET /api/v1/stocks`, `GET /api/v1/stocks/{stock}`, `POST /api/v1/stocks`, `PUT/PATCH /api/v1/stocks/{stock}`, `DELETE /api/v1/stocks/{stock}` | Leitura: `admin`, `gerente`; escrita: `admin` |
| Movimentos de stock | `GET /api/v1/stock-moviments`, `GET /api/v1/stock-moviments/{stockMoviment}`, `POST /api/v1/stock-moviments` | Leitura: `admin`, `gerente`; registo: `admin` |
| Unidades de medida | `GET /api/v1/unidades-medidas`, `GET /api/v1/unidades-medidas/{unidadeMedida}`, `POST /api/v1/unidades-medidas`, `PUT/PATCH /api/v1/unidades-medidas/{unidadeMedida}`, `DELETE /api/v1/unidades-medidas/{unidadeMedida}` | `admin` |
| Vendas | `GET /api/v1/vendas`, `GET /api/v1/vendas/{id}`, `POST /api/v1/vendas`, `PUT /api/v1/vendas/{id}`, `DELETE /api/v1/vendas/{id}` | `admin`, `gerente`, `caixa` |
| Itens de venda | `GET /api/v1/venda-itens`, `GET /api/v1/venda-itens/{id}`, `POST /api/v1/venda-itens`, `PUT/PATCH /api/v1/venda-itens/{id}`, `DELETE /api/v1/venda-itens/{id}` | `admin`, `gerente`, `caixa` |

`PUT` e `PATCH` são encaminhados para a mesma acção de actualização nos recursos em que ambos estão registados. Os pedidos `PATCH` permitem actualizações parciais nos FormRequests que definem regras condicionais para esse método.

Os itens de venda referenciam uma venda e um produto existentes. A quantidade deve ser pelo menos 1; valores monetários e taxas não podem ser negativos e aceitam até duas casas decimais.

## Exemplos de utilização

Os exemplos usam dados ilustrativos. Substitua o endereço, as credenciais, o token e os identificadores por valores válidos do seu ambiente. Os endpoints de gestão exigem uma conta com o papel indicado na tabela.

Defina a base URL numa shell Bash:

```bash
BASE_URL="http://127.0.0.1:8000"
```

### Iniciar sessão

Envie um email e uma palavra-passe existentes. A validação exige ambos os campos e que o email tenha formato válido.

```bash
curl -X POST "$BASE_URL/api/v1/login" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "email": "utilizador@example.com",
    "password": "<PALAVRA_PASSE>"
  }'
```

A resposta de sucesso contém `status`, `message`, `user` e `token`. Utilize o valor de `token` nas chamadas autenticadas:

```bash
TOKEN="<TOKEN_RECEBIDO_NO_LOGIN>"

curl "$BASE_URL/api/v1/me" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer $TOKEN"
```

### Registar um item de venda

O pedido deve indicar uma venda e um produto existentes, além da quantidade e dos valores do item. A rota requer o papel `admin`, `gerente` ou `caixa`.

```bash
curl -X POST "$BASE_URL/api/v1/venda-itens" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: ******" \
  -d '{
    "venda_id": 1,
    "produto_id": 1,
    "quantidade": 2,
    "preco_unitario": 100.00,
    "desconto": 0.00,
    "taxa_iva": 14.00,
    "valor_iva": 28.00,
    "subtotal": 200.00,
    "total": 228.00
  }'
```

### Criar uma categoria

`nome` é obrigatório. `descricao` e `estado` são opcionais; quando fornecido, `estado` deve ser `Activo` ou `Inactivo`. A rota requer o papel `admin`.

```bash
curl -X POST "$BASE_URL/api/v1/categorias" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "nome": "Bebidas",
    "descricao": "Bebidas e refrigerantes",
    "estado": "Activo"
  }'
```

### Registar um movimento de stock

O `stock_id` tem de referir um stock existente. `tipo` aceita `entrada`, `saida` ou `ajuste`; a quantidade tem de ser pelo menos 1 para entradas/saídas e pode ser 0 para um ajuste. Para uma saída, o saldo não pode ficar negativo. A rota requer o papel `admin`.

```bash
curl -X POST "$BASE_URL/api/v1/stock-moviments" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{
    "stock_id": 1,
    "tipo": "entrada",
    "quantidade": 5,
    "motivo": "Reposição"
  }'
```

Os movimentos registam o saldo anterior e posterior e actualizam o stock na mesma transacção. A listagem também aceita o filtro opcional `stock_id`, por exemplo `GET /api/v1/stock-moviments?stock_id=1`.

### Pedir recuperação de palavra-passe

O exemplo documenta a chamada existente, não um fluxo recomendado para produção. Consulte as limitações descritas em [Recuperação de palavra-passe](#recuperação-de-palavra-passe-implementação-parcial).

```bash
curl -X POST "$BASE_URL/api/v1/recuperar-senha" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"utilizador@example.com"}'
```

## Documentação OpenAPI/Swagger

O projecto inclui L5 Swagger e configura a interface em:

```text
http://127.0.0.1:8000/api/documentation
```

Depois de instalar as dependências e iniciar a aplicação, gere os ficheiros OpenAPI com:

```bash
php artisan l5-swagger:generate
```

A configuração define `storage/api-docs` como destino dos documentos gerados e usa JSON por predefinição. As operações de vendas e itens de venda também estão descritas com anotações OpenAPI. A geração deve ser executada no ambiente local para confirmar que todas as anotações actuais são válidas.

## Arquitectura

O projecto organiza a lógica de recursos em camadas:

1. **Rotas** — `routes/api.php` define caminhos, métodos HTTP, autenticação e restrições por papel.
2. **Controllers** — recebem os pedidos, coordenam a operação e formatam respostas JSON.
3. **FormRequests** — validam campos e referências para login e recursos como clientes, produtos, categorias, stocks, unidades e utilizadores.
4. **Services** — concentram operações de aplicação e, em casos como stock e utilizadores, transacções e regras de negócio.
5. **Repositories** — encapsulam operações de persistência Eloquent usadas pelos serviços.
6. **Models e migrations** — representam os dados, relações Eloquent e estrutura da base de dados.

O fluxo Repository → Service → Controller existe em vários módulos, incluindo categorias, clientes, produtos, stocks, movimentos, unidades, empresa e utilizadores. Não é universal: por exemplo, `AuthController` executa operações de autenticação e recuperação directamente, sem passar por um repositório/service dedicado.

Relações Eloquent confirmadas:

- uma categoria tem vários produtos;
- uma unidade de medida tem vários produtos;
- um produto pertence a uma categoria e a uma unidade de medida, e tem um stock;
- uma venda tem vários itens de venda; cada item pertence a uma venda e a um produto;
- um stock pertence a um produto e tem vários movimentos;
- um movimento pertence a um stock.

As migrations incluem ainda utilizadores, empresas, clientes, tokens de acesso, permissões/papéis e as tabelas de filas do Laravel.

## Filas e processamento assíncrono

O `.env.example` escolhe `QUEUE_CONNECTION=database`. As migrations incluem as tabelas `jobs`, `job_batches` e `failed_jobs`, e existe um job `EnviarEmailRecuperacaoSenha` que implementa `ShouldQueue`.

Para processar os jobs em desenvolvimento, inicie um worker separado:

```bash
php artisan queue:work
```

O envio de email também depende da configuração `MAIL_*`. O `.env.example` usa o mailer `log`, que não representa entrega por um servidor de email. Além disso, o job actual envia para um destinatário fixo no código. A funcionalidade de email precisa de revisão antes de uso real; não basta configurar o worker e o mailer.

## Testes automatizados

O repositório contém suites Feature e Unit. A configuração PHPUnit usa SQLite em memória, fila síncrona e mailer de teste. Para executar:

```bash
php artisan test
```

Também existe o script Composer:

```bash
composer test
```

Os testes encontrados cobrem autenticação e tokens, recuperação de palavra-passe, validação, respostas 404, clientes, persistência da empresa, CRUD/camadas de serviço e validação de utilizadores. A existência dos testes não garante que a suite esteja actualmente verde; os testes não foram executados durante a preparação deste README.

## Estado actual e próximos módulos

### Funcionalidades presentes no código

- Login e utilização de tokens Sanctum, consulta do utilizador autenticado, logout e renovação de token.
- Operações de gestão para utilizadores, categorias, produtos, clientes, vendas e itens de venda, stocks, movimentos de stock e unidades de medida.
- Consulta, criação e actualização da empresa.
- Papéis e permissões definidos via Spatie Laravel Permission, com middleware por papel nas rotas.
- Validação de pedidos através de FormRequests em vários módulos.

### Implementação parcial ou a validar

- Recuperação de palavra-passe: endpoints e job existem, mas o comportamento actual diverge da anotação OpenAPI e o envio usa destinatário fixo, URL local e token devolvido na resposta.
- Empresa: existem apenas criação, consulta por ID e actualização; não há endpoint de listagem ou eliminação.
- Swagger/OpenAPI: está configurado, mas as anotações encontradas não cobrem todo o catálogo de rotas.
- Seed de papéis: o seeder existe mas não é chamado pelo `DatabaseSeeder`.
- Cobertura de testes: existem testes de várias áreas, mas é necessário executá-los e reconciliá-los com as validações e o comportamento actual.

### Módulos não implementados nas rotas/modelos actuais

Não foram encontrados endpoints, models ou migrations para emissão de facturas, pagamentos ou relatórios. A API de vendas e itens de venda regista e gere os respectivos dados, mas não executa esses fluxos adicionais. A prioridade e o âmbito dos módulos em falta devem ser definidos pela equipa.

## Pontos a validar manualmente

- Confirmar o caminho da imagem de capa: o README reserva `assets/BaobaFac_api.png`, mas esse ficheiro não foi encontrado nesse local. Existe uma imagem com nome/localização diferentes em `resources/assets/`; não foi movida nem descrita.
- Executar `php artisan l5-swagger:generate` e confirmar a interface Swagger e a cobertura das operações.
- Executar `php artisan test` e resolver eventuais divergências entre testes e implementação.
- Rever a recuperação de palavra-passe: destinatário de email, URL gerada, exposição do token, resposta para emails desconhecidos e expiração.
- Rever os dados do `UserSeeder` e decidir como configurar papéis/utilizadores de forma segura em cada ambiente.
- Confirmar quais módulos comerciais, incluindo emissão de facturas, fazem parte do roadmap efectivo.
