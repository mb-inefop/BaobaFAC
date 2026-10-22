<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockMovimentRequest;
use App\Services\StockMovimentServices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'StockMoviment',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'stock_id', type: 'integer', example: 1),
        new OA\Property(property: 'user_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'tipo', type: 'string', enum: ['entrada', 'saida', 'ajuste'], example: 'entrada'),
        new OA\Property(property: 'quantidade', type: 'integer', example: 5),
        new OA\Property(property: 'saldo_anterior', type: 'integer', example: 10),
        new OA\Property(property: 'saldo_posterior', type: 'integer', example: 15),
        new OA\Property(property: 'motivo', type: 'string', nullable: true, example: 'Reposição'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'StockMovimentRequest',
    type: 'object',
    required: ['stock_id', 'tipo', 'quantidade'],
    properties: [
        new OA\Property(property: 'stock_id', type: 'integer', example: 1),
        new OA\Property(property: 'tipo', type: 'string', enum: ['entrada', 'saida', 'ajuste'], example: 'entrada'),
        new OA\Property(property: 'quantidade', type: 'integer', minimum: 0, example: 5, description: 'Em ajuste, representa o saldo final contado; em entrada/saída, representa unidades movimentadas.'),
        new OA\Property(property: 'motivo', type: 'string', nullable: true, maxLength: 255, example: 'Reposição'),
    ]
)]
class StockMovimentController extends Controller
{
    public function __construct(private StockMovimentServices $stockMovimentServices) {}

    #[OA\Get(
        path: '/api/v1/stock-moviments',
        summary: 'Listar movimentos de stock',
        description: 'Lista os movimentos em ordem decrescente; pode filtrar por stock_id.',
        security: [['bearerAuth' => []]],
        tags: ['Movimentos de stock'],
        parameters: [new OA\Parameter(name: 'stock_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Lista de movimentos'),
            new OA\Response(response: 422, description: 'stock_id inválido ou inexistente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'stock_id' => ['nullable', 'integer', 'exists:stocks,id'],
        ]);

        return response()->json([
            'status' => true,
            'stock_moviments' => $this->stockMovimentServices->getAll(
                isset($filters['stock_id']) ? (int) $filters['stock_id'] : null
            ),
        ]);
    }

    #[OA\Post(
        path: '/api/v1/stock-moviments',
        summary: 'Registar movimento de stock',
        description: 'Regista entrada, saída ou ajuste, actualiza o saldo do stock na mesma transacção e associa o utilizador autenticado. O tipo ajuste usa quantidade como saldo final contado.',
        security: [['bearerAuth' => []]],
        tags: ['Movimentos de stock'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/StockMovimentRequest')),
        responses: [
            new OA\Response(response: 201, description: 'Movimento registado'),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos ou saída superior ao saldo disponível'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(StockMovimentRequest $request): JsonResponse
    {
        $stockMoviment = $this->stockMovimentServices->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Movimento de stock registado com sucesso.',
            'stock_moviment' => $stockMoviment,
        ], 201);
    }

    #[OA\Get(
        path: '/api/v1/stock-moviments/{stockMoviment}',
        summary: 'Consultar movimento de stock',
        description: 'Retorna um movimento pelo identificador. Movimentos são imutáveis; correções devem ser registadas com novo movimento.',
        security: [['bearerAuth' => []]],
        tags: ['Movimentos de stock'],
        parameters: [new OA\Parameter(name: 'stockMoviment', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Movimento encontrado'),
            new OA\Response(response: 404, description: 'Movimento não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $stockMoviment): JsonResponse
    {
        return response()->json([
            'status' => true,
            'stock_moviment' => $this->stockMovimentServices->findOne($stockMoviment),
        ]);
    }
}
