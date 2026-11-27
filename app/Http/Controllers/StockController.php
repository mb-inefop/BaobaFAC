<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockRequest;
use App\Services\StockServices;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Stock',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'integer', example: 20, description: 'Unidades físicas em stock.'),
        new OA\Property(property: 'quantidade_reservada', type: 'integer', example: 4, description: 'Unidades reservadas para vendas pendentes; não editável directamente.'),
        new OA\Property(property: 'quantidade_minima', type: 'integer', example: 5),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'StockRequest',
    type: 'object',
    required: ['produto_id', 'quantidade', 'quantidade_minima'],
    properties: [
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'integer', minimum: 0, example: 20),
        new OA\Property(property: 'quantidade_minima', type: 'integer', minimum: 0, example: 5),
    ]
)]
class StockController extends Controller
{
    public function __construct(private StockServices $stockServices) {}

    #[OA\Get(
        path: '/api/v1/stocks',
        summary: 'Listar stocks',
        description: 'Lista os stocks com os respectivos produtos.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        responses: [
            new OA\Response(response: 200, description: 'Lista de stocks', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'status', type: 'boolean', example: true),
                new OA\Property(property: 'stocks', type: 'array', items: new OA\Items(ref: '#/components/schemas/Stock')),
            ])),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'stocks' => $this->stockServices->getAll(),
        ]);
    }

    #[OA\Post(
        path: '/api/v1/stocks',
        summary: 'Criar stock',
        description: 'Cria o stock de um produto. Se a quantidade inicial for maior que zero, regista também um ajuste inicial.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/StockRequest')),
        responses: [
            new OA\Response(response: 201, description: 'Stock criado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(StockRequest $request): JsonResponse
    {
        $stock = $this->stockServices->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Stock criado com sucesso.',
            'stock' => $stock,
        ], 201);
    }

    #[OA\Get(
        path: '/api/v1/stocks/{stock}',
        summary: 'Consultar stock',
        description: 'Retorna um stock pelo identificador.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        parameters: [new OA\Parameter(name: 'stock', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Stock encontrado'),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $stock): JsonResponse
    {
        return response()->json([
            'status' => true,
            'stock' => $this->stockServices->findOne($stock),
        ]);
    }

    #[OA\Put(
        path: '/api/v1/stocks/{stock}',
        summary: 'Actualizar stock',
        description: 'Actualiza o produto associado, a quantidade mínima e a quantidade. Alterações de quantidade são registadas como ajuste e não podem reduzir o saldo abaixo das reservas.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        parameters: [new OA\Parameter(name: 'stock', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/StockRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Stock actualizado'),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    #[OA\Patch(
        path: '/api/v1/stocks/{stock}',
        summary: 'Actualizar parcialmente o stock',
        description: 'Actualiza parcialmente o stock. Alterações de quantidade são registadas como ajuste e não podem reduzir o saldo abaixo das reservas.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        parameters: [new OA\Parameter(name: 'stock', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/StockRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Stock actualizado'),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(StockRequest $request, int $stock): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Stock actualizado com sucesso.',
            'stock' => $this->stockServices->update($stock, $request->validated()),
        ]);
    }

    #[OA\Delete(
        path: '/api/v1/stocks/{stock}',
        summary: 'Eliminar stock',
        description: 'Elimina stock apenas quando não tem reservas nem movimentos históricos.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        parameters: [new OA\Parameter(name: 'stock', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Stock eliminado'),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 422, description: 'Stock reservado ou com movimentos históricos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function destroy(int $stock): JsonResponse
    {
        $this->stockServices->delete($stock);

        return response()->json([
            'status' => true,
            'message' => 'Stock eliminado com sucesso.',
        ]);
    }
}
