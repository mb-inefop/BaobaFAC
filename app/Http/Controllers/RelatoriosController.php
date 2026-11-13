<?php

namespace App\Http\Controllers;

use App\Http\Requests\Relatorios\BaseRelatorioRequest;
use App\Http\Requests\Relatorios\RelatorioClientesRequest;
use App\Http\Requests\Relatorios\RelatorioDashboardRequest;
use App\Http\Requests\Relatorios\RelatorioFacturasRequest;
use App\Http\Requests\Relatorios\RelatorioPagamentosRequest;
use App\Http\Requests\Relatorios\RelatorioProdutosRequest;
use App\Http\Requests\Relatorios\RelatorioStockRequest;
use App\Http\Requests\Relatorios\RelatorioVendasRequest;
use App\Services\RelatoriosService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class RelatoriosController extends Controller
{
    public function __construct(private RelatoriosService $relatoriosService) {}

    #[OA\Get(
        path: '/api/v1/relatorios/dashboard',
        summary: 'Gerar relatório dashboard em PDF',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'download', in: 'query', description: 'Descarregar em vez de visualizar no navegador.', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Dashboard PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function dashboard(RelatorioDashboardRequest $request): Response
    {
        return $this->render('dashboard', $request);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/vendas',
        summary: 'Gerar relatório de vendas em PDF',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'cliente_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'estado', in: 'query', schema: new OA\Schema(type: 'string', enum: ['pendente', 'concluida', 'cancelada'])),
            new OA\Parameter(name: 'download', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de vendas PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function vendas(RelatorioVendasRequest $request): Response
    {
        return $this->render('vendas', $request);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/pagamentos',
        summary: 'Gerar relatório de pagamentos em PDF',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'cliente_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'estado', in: 'query', schema: new OA\Schema(type: 'string', enum: ['pendente', 'confirmado', 'cancelado'])),
            new OA\Parameter(name: 'download', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de pagamentos PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function pagamentos(RelatorioPagamentosRequest $request): Response
    {
        return $this->render('pagamentos', $request);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/produtos',
        summary: 'Gerar relatório de produtos em PDF',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'produto_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'categoria_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'estado', in: 'query', schema: new OA\Schema(type: 'string', enum: ['activo', 'inactivo'])),
            new OA\Parameter(name: 'download', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de produtos PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function produtos(RelatorioProdutosRequest $request): Response
    {
        return $this->render('produtos', $request);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/stock',
        summary: 'Gerar relatório de stock em PDF',
        description: 'situacao_stock aceita baixo, esgotado ou normal.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'produto_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'categoria_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'tipo_movimento', in: 'query', schema: new OA\Schema(type: 'string', enum: ['entrada', 'saida', 'ajuste'])),
            new OA\Parameter(name: 'situacao_stock', in: 'query', schema: new OA\Schema(type: 'string', enum: ['baixo', 'esgotado', 'normal'])),
            new OA\Parameter(name: 'download', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de stock PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function stock(RelatorioStockRequest $request): Response
    {
        return $this->render('stock', $request);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/clientes',
        summary: 'Gerar relatório de clientes em PDF',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'cliente_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'tipo_cliente', in: 'query', schema: new OA\Schema(type: 'string', enum: ['particular', 'empresa'])),
            new OA\Parameter(name: 'download', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de clientes PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function clientes(RelatorioClientesRequest $request): Response
    {
        return $this->render('clientes', $request);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/facturas',
        summary: 'Gerar relatório de facturas em PDF',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'cliente_id', in: 'query', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'estado', in: 'query', schema: new OA\Schema(type: 'string', enum: ['emitida', 'cancelada'])),
            new OA\Parameter(name: 'download', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório de facturas PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function facturas(RelatorioFacturasRequest $request): Response
    {
        return $this->render('facturas', $request);
    }

    #[OA\Get(
        path: '/api/v1/relatorios/{tipo}/pdf',
        summary: 'Visualizar ou descarregar relatório em PDF',
        description: 'Os filtros específicos são os mesmos do endpoint directo do tipo indicado. Enviar filtros de outro relatório resulta em erro 422.',
        security: [['bearerAuth' => []]],
        tags: ['Relatórios'],
        parameters: [
            new OA\Parameter(name: 'tipo', in: 'path', required: true, schema: new OA\Schema(type: 'string', enum: ['dashboard', 'vendas', 'pagamentos', 'produtos', 'stock', 'clientes', 'facturas'])),
            new OA\Parameter(name: 'periodo', in: 'query', schema: new OA\Schema(type: 'string', enum: ['diario', 'semanal', 'mensal', 'anual', 'personalizado'], default: 'mensal')),
            new OA\Parameter(name: 'data_inicio', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'data_fim', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'cliente_id', in: 'query', description: 'Relatórios de vendas, pagamentos, clientes e facturas.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'operador_id', in: 'query', description: 'Relatórios de vendas e pagamentos.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'produto_id', in: 'query', description: 'Relatórios de vendas, produtos e stock.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'categoria_id', in: 'query', description: 'Relatórios de produtos e stock.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'metodo_pagamento_id', in: 'query', description: 'Relatório de pagamentos.', schema: new OA\Schema(type: 'integer', minimum: 1)),
            new OA\Parameter(name: 'estado', in: 'query', description: 'Estado permitido pelo relatório indicado.', schema: new OA\Schema(type: 'string', enum: ['pendente', 'concluida', 'cancelada', 'confirmado', 'cancelado', 'activo', 'inactivo', 'emitida'])),
            new OA\Parameter(name: 'tipo_movimento', in: 'query', description: 'Relatório de stock: entrada, saida ou ajuste.', schema: new OA\Schema(type: 'string', enum: ['entrada', 'saida', 'ajuste'])),
            new OA\Parameter(name: 'situacao_stock', in: 'query', description: 'Relatório de stock: baixo, esgotado ou normal.', schema: new OA\Schema(type: 'string', enum: ['baixo', 'esgotado', 'normal'])),
            new OA\Parameter(name: 'tipo_cliente', in: 'query', description: 'Relatório de clientes: particular ou empresa.', schema: new OA\Schema(type: 'string', enum: ['particular', 'empresa'])),
            new OA\Parameter(name: 'download', in: 'query', schema: new OA\Schema(type: 'boolean', default: false)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Relatório PDF.', content: new OA\MediaType(mediaType: 'application/pdf', schema: new OA\Schema(type: 'string', format: 'binary'))),
            new OA\Response(response: 401, description: 'Não autenticado.'),
            new OA\Response(response: 403, description: 'Sem permissão.'),
            new OA\Response(response: 404, description: 'Tipo de relatório inválido.'),
            new OA\Response(response: 422, description: 'Filtros inválidos.'),
        ]
    )]
    public function pdf(string $tipo, Request $request): Response
    {
        $requestClass = match ($tipo) {
            'dashboard' => RelatorioDashboardRequest::class,
            'vendas' => RelatorioVendasRequest::class,
            'pagamentos' => RelatorioPagamentosRequest::class,
            'produtos' => RelatorioProdutosRequest::class,
            'stock' => RelatorioStockRequest::class,
            'clientes' => RelatorioClientesRequest::class,
            'facturas' => RelatorioFacturasRequest::class,
            default => abort(404, 'Tipo de relatório inválido.'),
        };
        /** @var BaseRelatorioRequest $validatedRequest */
        $validatedRequest = app($requestClass);

        return $this->render($tipo, $validatedRequest);
    }

    private function render(string $type, BaseRelatorioRequest $request): Response
    {
        return $this->relatoriosService->exportPdf(
            $type,
            $request->validated(),
            $request->boolean('download'),
            $request->user()?->name
        );
    }
}
