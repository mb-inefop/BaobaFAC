# Relatórios do BaobaFac

## Visão geral

O módulo de relatórios do BaobaFac foi implementado como parte da camada de gestão comercial da API. A sua finalidade é consolidar a informação existente em vendas, pagamentos, facturas, produtos, stock e clientes num conjunto de endpoints para consulta analítica e exportação em PDF.

Este módulo usa a mesma arquitectura do restante sistema: Controller → Service → Repository → Database. As regras de negócio e agregações são tratadas no Service, enquanto as consultas e agregações SQL ficam no Repository. Os Controllers apenas recebem a requisição HTTP, validam/normalizam os filtros e devolvem uma resposta JSON consistente.

## Arquitetura

### Fluxo de uma requisição

1. O cliente chama um endpoint da API, por exemplo `GET /api/v1/relatorios/vendas`.
2. O `RelatoriosController` recebe a requisição e usa o `RelatorioRequest` para validar filtros como `periodo`, `data_inicio` e `data_fim`.
3. O Controller chama o `RelatoriosService`, que coordena o processamento dos dados e aplica regras de agregação.
4. O Service usa o `RelatoriosRepository` para aceder aos modelos e executar queries de agregação.
5. O resultado é devolvido em JSON, com a estrutura geral `status`, `message` e `data`.

## Estrutura dos ficheiros

- `app/Http/Controllers/RelatoriosController.php`: expõe os endpoints de consulta e PDF.
- `app/Http/Requests/RelatorioRequest.php`: valida os filtros e rejeita combinações inválidas.
- `app/Services/RelatoriosService.php`: calcula os indicadores e consolida os dados por relatório.
- `app/Repositories/RelatoriosRepository.php`: encapsula as queries de agregação e os filtros temporais.
- `docs/relatorios-tecnico.md`: documentação técnica do módulo.

## Principais métodos

### `RelatoriosController::dashboard`

Gera o dashboard geral com indicadores do negócio e dados para gráficos.

### `RelatoriosController::vendas`

Gera o relatório de vendas com totais, contagens por estado, ticket médio e detalhe de produtos mais vendidos.

### `RelatoriosController::pagamentos`

Calcula o montante confirmado, pendente e cancelado, bem como trocos e valores por método de pagamento.

### `RelatoriosController::produtos`

Agrupa a informação de produtos, incluindo quantidade total comercializada, produtos activos, inactivos e valor comercializado por artigo.

### `RelatoriosController::stock`

Recupera dados de stock actual, alertas de stock baixo, produtos esgotados e histórico de movimentos.

### `RelatoriosController::clientes`

Agrupa clientes por compras no período, clientes sem compras e principais clientes por volume de compras.

### `RelatoriosController::facturas`

Calcula a facturação emitida, o IVA e o detalhe de facturas por cliente/período.

## Filtros disponíveis

- `periodo`: `diario`, `semanal`, `mensal`, `anual`, `personalizado`
- `data_inicio`
- `data_fim`
- `cliente_id`
- `operador_id`
- `produto_id`
- `metodo_pagamento_id`

A definição dos critérios de data usa a coluna de timestamps disponíveis em cada tabela do sistema: vendas usam `updated_at`, pagamentos usam `confirmado_em`, facturas usam `data_emissao` e stock usa `created_at` para movimentos.

## Critério para clientes recorrentes

Neste módulo, um cliente é considerado recorrente quando efetuou pelo menos duas vendas concluídas no período filtrado.

## Endpoints implementados

- `GET /api/v1/relatorios/dashboard`
- `GET /api/v1/relatorios/vendas`
- `GET /api/v1/relatorios/pagamentos`
- `GET /api/v1/relatorios/produtos`
- `GET /api/v1/relatorios/stock`
- `GET /api/v1/relatorios/clientes`
- `GET /api/v1/relatorios/facturas`
- `GET /api/v1/relatorios/{tipo}/pdf`

## Observações

A implementação foi pensada para ser compatível com a arquitetura existente do BaobaFac e com os modelos já definidos. Quando houver dados insuficientes para uma análise, o módulo devolve zero ou lista vazia em vez de inventar conclusões.
