# Relatórios do BaobaFac

## Arquitectura

Os relatórios seguem Controller → Service → Repository. Os Form Requests específicos validam os filtros, o Repository executa as consultas e agregações, o Service prepara os indicadores e observações, e as views Blade apresentam os documentos PDF. Os PDFs dos relatórios são gerados com Spatie Browsershot/Puppeteer e Chromium headless; as facturas continuam a usar DomPDF.

Todos os endpoints apresentam o PDF no navegador por omissão. O parâmetro `download=true` força a transferência do ficheiro. Os PDFs incluem identificação e logótipo da empresa quando configurado, título, período, data/hora de emissão, utilizador, indicadores, tabelas, observações, rodapé e numeração de páginas. Um relatório vazio continua a produzir um PDF válido com essa indicação.

## Endpoints

Todos os endpoints abaixo são `GET`, requerem autenticação e devolvem `application/pdf`.

| Endpoint | Filtros específicos |
|---|---|
| `/api/v1/relatorios/dashboard` | Apenas período |
| `/api/v1/relatorios/vendas` | `cliente_id`, `operador_id`, `produto_id`, `estado` (`pendente`, `concluida`, `cancelada`) |
| `/api/v1/relatorios/pagamentos` | `cliente_id`, `operador_id`, `metodo_pagamento_id`, `estado` (`pendente`, `confirmado`, `cancelado`) |
| `/api/v1/relatorios/produtos` | `produto_id`, `categoria_id`, `estado` (`activo`, `inactivo`) |
| `/api/v1/relatorios/stock` | `produto_id`, `categoria_id`, `tipo_movimento` (`entrada`, `saida`, `ajuste`), `situacao_stock` (`baixo`, `esgotado`, `normal`) |
| `/api/v1/relatorios/clientes` | `cliente_id`, `tipo_cliente` (`particular`, `empresa`) |
| `/api/v1/relatorios/facturas` | `cliente_id`, `estado` (`emitida`, `cancelada`) |
| `/api/v1/relatorios/{tipo}/pdf` | Mantido como endpoint compatível; os filtros aceites dependem de `tipo` |

Todos aceitam `periodo` (`diario`, `semanal`, `mensal`, `anual` ou `personalizado`), `data_inicio`, `data_fim` e `download`. O padrão é mensal. O período personalizado exige ambas as datas, no formato `YYYY-MM-DD`; a data final não pode anteceder a inicial. Os identificadores têm de existir.

## Regras dos indicadores

- Vendas, clientes e produtos usam itens de vendas concluídas para indicadores de actividade e comercialização. A data comercial da venda é o seu `updated_at`, usado no fluxo de conclusão existente.
- Os pagamentos são filtrados por `confirmado_em` quando disponível e, para estados sem confirmação, pelo `created_at`. Só pagamentos confirmados contam como recebimentos. O valor em dívida é calculado sobre vendas concluídas do período, deduzindo pagamentos confirmados associados a cada venda.
- Facturas são filtradas pela data `data_emissao`; valor facturado e IVA correspondem a documentos emitidos. Cancelamentos são apresentados separadamente.
- O saldo de stock é o saldo actual. Entradas, saídas e ajustes são os movimentos registados no intervalo seleccionado.
- Clientes recorrentes são os que têm pelo menos duas compras concluídas no período.

Os valores vendidos, facturados e recebidos são indicadores diferentes e não são somados entre si.

## Implementação

- `app/Http/Controllers/RelatoriosController.php`: endpoints PDF e documentação OpenAPI.
- `app/Http/Requests/Relatorios/`: validação de filtros por relatório.
- `app/Services/RelatoriosService.php`: normalização temporal, indicadores e preparação do documento.
- `app/Repositories/RelatoriosRepository.php`: consultas, agregações e filtros.
- `resources/views/relatorios/pdf.blade.php`: apresentação e paginação do PDF.

## Browsershot, Chart.js e Ubuntu

Browsershot v5 requer PHP 8.2+, Node.js 22+ e Puppeteer 23+. O projecto declara `spatie/browsershot`, `puppeteer` e `chart.js` como dependências. No ambiente Ubuntu, instale Node 22 ou superior, depois execute na raiz do projecto:

```bash
npm install
npx puppeteer browsers install chrome
```

O Chrome headless requer as bibliotecas do sistema. Em Ubuntu 24.04:

```bash
sudo apt update
sudo apt install libasound2t64 libatk1.0-0 libatk-bridge2.0-0 libcairo2 libcups2 libdbus-1-3 libexpat1 libfontconfig1 libgbm1 libgcc1 libglib2.0-0 libgtk-3-0 libnspr4 libpango-1.0-0 libpangocairo-1.0-0 libstdc++6 libx11-6 libx11-xcb1 libxcb1 libxcomposite1 libxcursor1 libxdamage1 libxext6 libxfixes3 libxi6 libxrandr2 libxrender1 libxss1 libxtst6
```

Em Ubuntu 22.04, use `libasound2` no lugar de `libasound2t64`. O utilizador que executa PHP-FPM/queue precisa de acesso ao binário Node, às dependências instaladas em `node_modules` e ao Chrome descarregado pelo Puppeteer. Se `node` não estiver no `PATH` desse utilizador, defina `BROWSERSHOT_NODE_BINARY` com o caminho absoluto. Se for necessário usar uma instalação específica do Chrome, defina `BROWSERSHOT_CHROME_PATH`. `BROWSERSHOT_NODE_MODULE_PATH` por omissão aponta para `base_path('node_modules')`; `BROWSERSHOT_TIMEOUT` e `BROWSERSHOT_CHARTS_TIMEOUT` configuram os limites de execução.

Em sistemas onde o AppArmor bloqueia o sandbox de Chrome para utilizadores sem privilégios, configure as permissões de user namespaces de acordo com a política de segurança do servidor e a documentação da distribuição. Não desactive o sandbox do Chromium globalmente. Os gráficos usam Chart.js instalado localmente, sem depender de CDN. Browsershot aguarda `window.__reportChartsReady` antes de imprimir; quando não há dados para gráficos, omite a biblioteca e os canvas e ainda gera o PDF normalmente.
