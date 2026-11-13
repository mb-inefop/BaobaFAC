# Dados de demonstração

O seeder cria dados fictícios para testar a API BaobabFac em desenvolvimento. Não altera o `DatabaseSeeder` nem executa migrations ou `migrate:fresh`.

## Execução

Executar migrations pendentes numa base de desenvolvimento ou de testes, se necessário:

```bash
php artisan migrate
```

Gerar os dados de demonstração:

```bash
php artisan demo:seed
```

Também é possível executar o seeder directamente:

```bash
php artisan db:seed --class='Database\Seeders\DemoDatabaseSeeder'
```

O comando só funciona nos ambientes `local` e `testing`. O seeder remove e recria apenas os dados identificados pelos marcadores `DEMO-`, pelos clientes com NIF `DEMO-NIF-...` e pelas contas `@demo.baobafac.test`; mantém os utilizadores de demonstração e repõe as respectivas palavras-passe. Dados de outras contas, clientes e produtos não são alvo da limpeza. A empresa existente não é alterada; uma empresa fictícia é criada apenas quando ainda não existe nenhuma.

Não execute o seeder numa base de produção. Ele não executa migrations e não elimina dados reais, mas cria registos de demonstração e repõe os registos previamente identificados como tal.

## Dados criados

- 1 administrador, 2 gerentes e 3 caixas.
- 10 categorias, 5 unidades de medida, 50 produtos e 40 clientes.
- 50 registos de stock: 35 com stock normal, 10 abaixo do mínimo e 5 esgotados.
- 60 vendas, cada uma com 2 a 5 itens: 44 concluídas, 8 pendentes e 8 canceladas.
- 44 facturas, emitidas pelas operações do serviço de facturação para todas as vendas concluídas.
- 44 pagamentos: pagamentos confirmados totais, pagamentos parciais, pendentes e cancelados.
- Movimentos de stock e eventos de auditoria gerados pelos Services chamados pelo seeder.

As vendas e operações associadas são distribuídas por aproximadamente seis meses. Os valores, clientes, produtos, NIFs e referências são fictícios. Os IDs gerados variam entre execuções.

## Contas de demonstração

As seis contas usam a palavra-passe `DemoBaobab2026!`.

| Perfil | Email |
|---|---|
| Administrador | `admin@demo.baobafac.test` |
| Gerente | `gerente01@demo.baobafac.test` |
| Gerente | `gerente02@demo.baobafac.test` |
| Caixa | `caixa01@demo.baobafac.test` |
| Caixa | `caixa02@demo.baobafac.test` |
| Caixa | `caixa03@demo.baobafac.test` |

Estas credenciais são exclusivamente para desenvolvimento e testes; não as utilize em produção.

## Autenticação e testes pela API

Obter um token:

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H 'Content-Type: application/json' \
  -d '{"email":"admin@demo.baobafac.test","password":"DemoBaobab2026!"}'
```

Usar o `token` devolvido no cabeçalho `Authorization: Bearer <token>`. A API está sob `/api/v1`. As rotas respeitam os papéis existentes: operações de vendas, itens, pagamentos e facturas aceitam `admin`, `gerente` ou `caixa`; relatórios e auditoria exigem `admin` ou `gerente`.

### Módulos transaccionais

Use os IDs devolvidos nas respostas ou consulte as listas autenticadas:

| Módulo | Rotas principais |
|---|---|
| Produtos e stock | `GET /api/v1/produtos`, `GET /api/v1/stocks`, `GET /api/v1/stock-moviments` |
| Clientes | `GET /api/v1/clientes` |
| Vendas | `GET /api/v1/vendas`, `POST /api/v1/vendas`, `POST /api/v1/venda-itens`, `POST /api/v1/vendas/{id}/concluir` |
| Facturas | `GET /api/v1/facturas`, `GET /api/v1/facturas/{factura}`, `GET /api/v1/facturas/{factura}/itens`, `GET /api/v1/facturas/{factura}/pdf` |
| Pagamentos | `GET /api/v1/pagamentos`, `GET /api/v1/vendas/{id}/pagamentos`, `GET /api/v1/vendas/{id}/situacao-financeira`, `POST /api/v1/vendas/{id}/pagamentos`, `POST /api/v1/pagamentos/{id}/confirmar`, `POST /api/v1/pagamentos/{id}/cancelar` |
| Auditoria | `GET /api/v1/auditoria`, `GET /api/v1/auditoria/modulo/{modulo}`, `GET /api/v1/auditoria/entidade/{entidade}/{id}`, `GET /api/v1/auditoria/utilizador/{id}` |

### Relatórios

Use um perfil `admin` ou `gerente`:

```text
GET /api/v1/relatorios/dashboard?periodo=mensal
GET /api/v1/relatorios/vendas?periodo=semanal&operador_id=1
GET /api/v1/relatorios/pagamentos?periodo=anual&estado=confirmado
GET /api/v1/relatorios/produtos?periodo=mensal&categoria_id=1
GET /api/v1/relatorios/stock?periodo=mensal&situacao_stock=baixo
GET /api/v1/relatorios/clientes?periodo=personalizado&data_inicio=2026-10-01&data_fim=2026-10-31&tipo_cliente=empresa
GET /api/v1/relatorios/facturas?periodo=anual&estado=emitida
GET /api/v1/relatorios/vendas/pdf?periodo=mensal&download=true
```

Todos os endpoints de relatórios devolvem PDF: por omissão para visualização no navegador, ou como transferência com `download=true`. Os períodos aceites são `diario`, `semanal`, `mensal`, `anual` e `personalizado`; o período predefinido é mensal. O período personalizado exige `data_inicio` e `data_fim`. Os filtros específicos dependem do relatório e estão descritos em [relatorios-tecnico.md](./relatorios-tecnico.md).

## Cenários de negócio

- Criação e actualização de produto e criação de clientes com registos de auditoria.
- Criação de vendas e itens, conclusão com baixa de stock e auditoria automática.
- Vendas pendentes e canceladas sem baixa de stock; vendas concluídas com factura e itens históricos.
- Pagamentos em dinheiro confirmados pelo serviço, pagamentos electrónicos confirmados ou parciais, pagamentos pendentes e cancelados.
- Stock normal, baixo e esgotado, incluindo movimentos iniciais e saídas por vendas.
- Actividade em várias datas para consultar períodos diário, semanal, mensal, anual e personalizado.

Para validar a geração de ponta a ponta:

```bash
php artisan test --filter=DemoDatabaseSeederTest
```
