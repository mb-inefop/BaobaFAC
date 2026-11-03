<?php

namespace App\Http\Controllers;

use App\Services\FacturaServices;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'FacturaItem',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'factura_id', type: 'integer', example: 2),
        new OA\Property(property: 'venda_item_id', type: 'integer', example: 10),
        new OA\Property(property: 'descricao', type: 'string', example: 'Produto Exemplo'),
        new OA\Property(property: 'codigo_produto', type: 'string', nullable: true, example: 'PRD-001'),
        new OA\Property(property: 'quantidade', type: 'string', example: '2.000'),
        new OA\Property(property: 'preco_unitario', type: 'string', example: '100.00'),
        new OA\Property(property: 'desconto', type: 'string', example: '10.00', description: 'Percentagem de desconto copiada do item da venda.'),
        new OA\Property(property: 'taxa_iva', type: 'string', example: '14.00'),
        new OA\Property(property: 'valor_iva', type: 'string', example: '25.20'),
        new OA\Property(property: 'subtotal', type: 'string', example: '200.00'),
        new OA\Property(property: 'total', type: 'string', example: '205.20'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
class FacturaItensController extends Controller
{
    public function __construct(private FacturaServices $facturaServices) {}

    #[OA\Get(
        path: '/api/v1/facturas/{factura}/itens',
        summary: 'Consultar itens da factura',
        description: 'Retorna os itens imutáveis associados à factura.',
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
                description: 'Itens da factura',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'itens', type: 'array', items: new OA\Items(ref: '#/components/schemas/FacturaItem')),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
            new OA\Response(response: 403, description: 'Sem autorização'),
            new OA\Response(response: 404, description: 'Factura não encontrada'),
            new OA\Response(response: 500, description: 'Erro interno ao consultar itens'),
        ]
    )]
    public function index(string $factura): JsonResponse
    {
        return response()->json([
            'status' => true,
            'itens' => $this->facturaServices->getItens($factura),
        ]);
    }
}
