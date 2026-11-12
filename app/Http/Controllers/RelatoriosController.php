<?php

namespace App\Http\Controllers;

use App\Http\Requests\RelatorioRequest;
use App\Services\RelatoriosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RelatorioResposta',
    type: 'object',
    properties: [
        new OA\Property(property: 'status', type: 'boolean', example: true),
        new OA\Property(property: 'message', type: 'string', example: 'Relatório gerado com sucesso.'),
        new OA\Property(
            property: 'data',
            type: 'object',
            example: [
                'relatorio' => 'vendas',
                'periodo' => ['periodo' => 'mensal', 'data_inicio' => '2026-10-01', 'data_fim' => '2026-10-31'],
                'indicadores' => ['quantidade_vendas_concluidas' => 12, 'valor_total_vendido' => 24500.00],
                'detalhes' => ['vendas_por_dia' => []],
            ]
        ),
    ]
)]
class RelatoriosController extends Controller
{
    public function __construct(
        private RelatoriosService $relatoriosService
    ) {}

    #[OA\Get(
        path: '/api/v1/relatorios/dashboard',
        summary: 'Consultar dashboard de relatórios',
        description: 'Retorna os principais indicadores e gráficos do sistema para o período seleccionado.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Dashboard gerado com sucesso.', content: new OA\JsonContent(ref: '#/components/schemas/RelatorioResposta')),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para consultar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function dashboard(RelatorioRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Relatório gerado com sucesso.',
            'data' => $this->relatoriosService->dashboard($request->validated()),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/vendas',
        summary: 'Consultar relatório de vendas',
        description: 'Retorna indicadores e detalhes de vendas, com filtros opcionais.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de vendas gerado com sucesso.', content: new OA\JsonContent(ref: '#/components/schemas/RelatorioResposta')),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para consultar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function vendas(RelatorioRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Relatório de vendas gerado com sucesso.',
            'data' => $this->relatoriosService->vendas($request->validated()),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/pagamentos',
        summary: 'Consultar relatório de pagamentos',
        description: 'Retorna indicadores e totais de pagamentos, com filtros opcionais.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de pagamentos gerado com sucesso.', content: new OA\JsonContent(ref: '#/components/schemas/RelatorioResposta')),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para consultar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function pagamentos(RelatorioRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Relatório de pagamentos gerado com sucesso.',
            'data' => $this->relatoriosService->pagamentos($request->validated()),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/produtos',
        summary: 'Consultar relatório de produtos',
        description: 'Retorna indicadores de produtos e produtos mais e menos vendidos.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de produtos gerado com sucesso.', content: new OA\JsonContent(ref: '#/components/schemas/RelatorioResposta')),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para consultar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function produtos(RelatorioRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Relatório de produtos gerado com sucesso.',
            'data' => $this->relatoriosService->produtos($request->validated()),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/stock',
        summary: 'Consultar relatório de stock',
        description: 'Retorna o estado actual do stock, alertas e movimentos no período.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de stock gerado com sucesso.', content: new OA\JsonContent(ref: '#/components/schemas/RelatorioResposta')),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para consultar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function stock(RelatorioRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Relatório de stock gerado com sucesso.',
            'data' => $this->relatoriosService->stock($request->validated()),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/clientes',
        summary: 'Consultar relatório de clientes',
        description: 'Retorna indicadores e detalhes de compras dos clientes.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de clientes gerado com sucesso.', content: new OA\JsonContent(ref: '#/components/schemas/RelatorioResposta')),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para consultar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function clientes(RelatorioRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Relatório de clientes gerado com sucesso.',
            'data' => $this->relatoriosService->clientes($request->validated()),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/facturas',
        summary: 'Consultar relatório de facturas',
        description: 'Retorna indicadores de facturas emitidas e canceladas.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de facturas gerado com sucesso.', content: new OA\JsonContent(ref: '#/components/schemas/RelatorioResposta')),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para consultar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function facturas(RelatorioRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Relatório de facturas gerado com sucesso.',
            'data' => $this->relatoriosService->facturas($request->validated()),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/{tipo}/pdf',
        summary: 'Exportar relatório em PDF',
        description: 'Gera um PDF de um dos relatórios disponíveis. Por omissão, o PDF é apresentado no navegador; use download=true para o descarregar.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'tipo', in: 'path', required: true, description: 'Tipo de relatório a exportar.', schema: new OA\Schema(type: 'string', enum: ['dashboard', 'vendas', 'pagamentos', 'produtos', 'stock', 'clientes', 'facturas'], example: 'vendas')),
            new OA\Parameter(name: 'periodo', in: 'query', description: 'Período do relatório.', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal', example: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', description: 'Data inicial (use com data_fim para definir um intervalo personalizado).', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-01')),
            new OA\Parameter(name: 'data_fim', in: 'query', description: 'Data final; não pode ser anterior a data_inicio.', schema: new OA\Schema(type: 'string', format: 'date', example: '2026-10-31')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Filtrar por ID do cliente.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Filtrar por ID do operador.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Filtrar por ID do produto.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Filtrar por ID do método de pagamento.', schema: new OA\Schema(type: 'integer', minimum: 1, example: 1)),
            new OA\Parameter(name: 'download', in: 'query', description: 'Descarregar o PDF em vez de o apresentar no navegador.', schema: new OA\Schema(type: 'boolean', default: false, example: true)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'PDF do relatório gerado com sucesso.',
                content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))
            ),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão para exportar relatórios.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function pdf(string $tipo, RelatorioRequest $request): mixed
    {
        $download = (bool) $request->boolean('download', false);

        return $this->relatoriosService->exportPdf($tipo, $request->validated(), $download);
    }
}
