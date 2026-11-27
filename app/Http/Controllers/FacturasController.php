<?php

namespace App\Http\Controllers;

use App\Http\Requests\FacturaRequest;
use App\Services\FacturaServices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Factura',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'venda_id', type: 'integer', example: 12),
        new OA\Property(property: 'codigo_factura', type: 'string', example: 'FAC-550E8400-E29B-41D4-A716-446655440000'),
        new OA\Property(property: 'data_emissao', type: 'string', format: 'date-time'),
        new OA\Property(property: 'empresa_nome', type: 'string', example: 'BaobaFac Comercial'),
        new OA\Property(property: 'empresa_nif', type: 'string', example: '5000000000'),
        new OA\Property(property: 'empresa_endereco', type: 'string', example: 'Luanda'),
        new OA\Property(property: 'empresa_email', type: 'string', format: 'email', nullable: true),
        new OA\Property(property: 'empresa_telefone', type: 'string', nullable: true),
        new OA\Property(property: 'cliente_id', type: 'integer', nullable: true, example: 4),
        new OA\Property(property: 'cliente_nome', type: 'string', nullable: true, example: 'Cliente Exemplo'),
        new OA\Property(property: 'cliente_nif', type: 'string', nullable: true, example: '5412345678'),
        new OA\Property(property: 'cliente_endereco', type: 'string', nullable: true, example: 'Talatona'),
        new OA\Property(property: 'subtotal', type: 'string', example: '200.00'),
        new OA\Property(property: 'desconto_total', type: 'string', example: '20.00'),
        new OA\Property(property: 'total_iva', type: 'string', example: '25.20'),
        new OA\Property(property: 'total', type: 'string', example: '205.20'),
        new OA\Property(property: 'estado', type: 'string', example: 'emitida'),
        new OA\Property(property: 'itens', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacturaItem')),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'FacturaEmitirRequest',
    type: 'object',
    required: ['venda_id'],
    properties: [
        new OA\Property(property: 'venda_id', type: 'integer', minimum: 1, example: 12),
    ]
)]
class FacturasController extends Controller
{
    public function __construct(private FacturaServices $facturaServices) {}

    #[OA\Get(
        path: '/api/v1/facturas',
        summary: 'Listar facturas',
        description: 'Lista as facturas emitidas e os respectivos itens históricos.',
        security: [['bearerAuth' => []]],
        tags: ['Facturas'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de facturas',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'facturas', type: 'array', items: new OA\Items(ref: '#/components/schemas/Factura')),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
            new OA\Response(response: 403, description: 'Sem autorização'),
            new OA\Response(response: 500, description: 'Erro interno ao consultar facturas'),
        ]
    )]
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'facturas' => $this->facturaServices->getAll(),
        ]);
    }

    #[OA\Post(
        path: '/api/v1/facturas',
        summary: 'Emitir factura',
        description: 'Emite uma factura apenas para uma venda concluída com o pagamento integral confirmado. A factura e os seus itens são criados numa única transacção.',
        security: [['bearerAuth' => []]],
        tags: ['Facturas'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/FacturaEmitirRequest')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Factura emitida',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Factura emitida com sucesso.'),
                    new OA\Property(property: 'factura', ref: '#/components/schemas/Factura'),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
            new OA\Response(response: 403, description: 'Sem autorização'),
            new OA\Response(response: 404, description: 'Venda ou empresa não encontrada'),
            new OA\Response(response: 409, description: 'A venda já possui uma factura'),
            new OA\Response(response: 422, description: 'Dados inválidos, venda sem pagamento integral confirmado, venda sem itens ou dados da empresa incompletos'),
            new OA\Response(response: 500, description: 'Erro interno durante a emissão; a transacção é revertida'),
        ]
    )]
    public function store(FacturaRequest $request): JsonResponse
    {
        $factura = $this->facturaServices->create((int) $request->validated('venda_id'));

        return response()->json([
            'status' => true,
            'message' => 'Factura emitida com sucesso.',
            'factura' => $factura,
        ], 201);
    }

    #[OA\Get(
        path: '/api/v1/facturas/{factura}',
        summary: 'Consultar factura',
        description: 'Consulta uma factura e os itens copiados no momento da emissão.',
        security: [['bearerAuth' => []]],
        tags: ['Facturas'],
        parameters: [
            new OA\Parameter(
                name: 'factura',
                in: 'path',
                required: true,
                description: 'ID da factura, código da factura (codigo_factura) ou ID da venda associada.',
                schema: new OA\Schema(type: 'string', example: 'FAC-550E8400-E29B-41D4-A716-446655440000')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Factura encontrada',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'factura', ref: '#/components/schemas/Factura'),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
            new OA\Response(response: 403, description: 'Sem autorização'),
            new OA\Response(response: 404, description: 'Factura não encontrada'),
            new OA\Response(response: 500, description: 'Erro interno ao consultar factura'),
        ]
    )]
    public function show(string $factura): JsonResponse
    {
        return response()->json([
            'status' => true,
            'factura' => $this->facturaServices->findOne($factura),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/facturas/{factura}/pdf',
        summary: 'Visualizar ou descarregar factura PDF',
        description: 'Gera um PDF a partir dos dados persistidos da factura. Use download=true para descarregar; por omissão, o PDF é apresentado no browser.',
        security: [['bearerAuth' => []]],
        tags: ['Facturas'],
        parameters: [
            new OA\Parameter(
                name: 'factura',
                in: 'path',
                required: true,
                description: 'ID da factura, código da factura (codigo_factura) ou ID da venda associada.',
                schema: new OA\Schema(type: 'string', example: 'FAC-550E8400-E29B-41D4-A716-446655440000')
            ),
            new OA\Parameter(
                name: 'download',
                in: 'query',
                required: false,
                schema: new OA\Schema(type: 'boolean', default: false),
                example: false
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Documento PDF da factura retornado com sucesso.',
                // Esta é a forma mais limpa e standard no Swagger-PHP para definir formatos binários/ficheiros
                content: [
                    new OA\MediaType(
                        mediaType: 'application/pdf',
                        schema: new OA\Schema(type: 'string', format: 'binary')
                    ),
                ]
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
            new OA\Response(response: 403, description: 'Sem autorização'),
            new OA\Response(response: 404, description: 'Factura não encontrada'),
            new OA\Response(response: 500, description: 'Erro interno ao gerar o PDF'),
        ]
    )]
    public function pdf(string $factura, Request $request): Response
    {
        return $this->facturaServices->gerarPdf(
            $factura,
            $request->boolean('download')
        );
    }
}
