<?php

namespace App\Http\Controllers;

use App\Http\Requests\StockRequest;
use App\Services\StockServices;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Stock',
    type: 'object',
    title: 'Stock',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'number', format: 'float', example: 25.500),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'StockRequest',
    type: 'object',
    required: ['quantidade'],
    properties: [
        new OA\Property(property: 'quantidade', type: 'number', format: 'float', minimum: 0, example: 25.500),
    ]
)]
class StockController extends Controller
{
    public function __construct(
        private StockServices $stockServices
    ) {
    }

    #[OA\Get(
        path: '/api/v1/stocks',
        summary: 'Listar stocks',
        description: 'Retorna todos os registos de stock, do mais recente para o mais antigo.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de stocks retornada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista de stocks cadastrados'),
                    new OA\Property(property: 'stocks', type: 'array', items: new OA\Items(ref: '#/components/schemas/Stock')),
                ])
            ),
            new OA\Response(response: 404, description: 'Não existem stocks cadastrados'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(): JsonResponse
    {
        $stocks = $this->stockServices->getAll();

        if ($stocks->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Não foram encontrados registos de stock',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lista de stocks cadastrados',
            'stocks' => $stocks,
        ], 200);
    }

    #[OA\Post(
        path: '/api/v1/stocks',
        summary: 'Cadastrar stock',
        description: 'Cria um registo de stock com a quantidade indicada.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/StockRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Stock cadastrado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Stock cadastrado com sucesso'),
                    new OA\Property(property: 'stock', ref: '#/components/schemas/Stock'),
                ])
            ),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao cadastrar stock'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(StockRequest $request): JsonResponse
    {
        try {
            $stock = $this->stockServices->create($request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Stock cadastrado com sucesso',
                'stock' => $stock,
            ], 200);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao cadastrar stock',
            ], 500);
        }
    }

    #[OA\Get(
        path: '/api/v1/stocks/{stock}',
        summary: 'Consultar stock',
        description: 'Retorna os dados do registo de stock indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        parameters: [
            new OA\Parameter(name: 'stock', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Stock encontrado',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Stock encontrado'),
                    new OA\Property(property: 'stock', ref: '#/components/schemas/Stock'),
                ])
            ),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $stock): JsonResponse
    {
        $stock = $this->stockServices->findOne($stock);

        return response()->json([
            'status' => true,
            'message' => 'Stock encontrado',
            'stock' => $stock,
        ], 200);
    }

    #[OA\Put(
        path: '/api/v1/stocks/{stock}',
        summary: 'Actualizar stock',
        description: 'Actualiza a quantidade do registo de stock indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        parameters: [
            new OA\Parameter(name: 'stock', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/StockRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Stock actualizado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Stock actualizado com sucesso'),
                    new OA\Property(property: 'stock', ref: '#/components/schemas/Stock'),
                ])
            ),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao actualizar stock'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(StockRequest $request, int $stock): JsonResponse
    {
        try {
            $stock = $this->stockServices->update($stock, $request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Stock actualizado com sucesso',
                'stock' => $stock->fresh(),
            ], 200);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'status' => false,
                'message' => 'Stock não encontrado',
            ], 404);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao actualizar stock',
            ], 500);
        }
    }

    #[OA\Delete(
        path: '/api/v1/stocks/{stock}',
        summary: 'Eliminar stock',
        description: 'Elimina o registo de stock indicado, desde que não esteja associado a um produto.',
        security: [['bearerAuth' => []]],
        tags: ['Stocks'],
        parameters: [
            new OA\Parameter(name: 'stock', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Stock eliminado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Stock eliminado com sucesso'),
                ])
            ),
            new OA\Response(response: 404, description: 'Stock não encontrado'),
            new OA\Response(response: 409, description: 'O stock está associado a um produto'),
            new OA\Response(response: 500, description: 'Erro ao eliminar stock; pode estar associado a um produto'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function destroy(int $stock): JsonResponse
    {
        try {
            $this->stockServices->delete($stock);

            return response()->json([
                'status' => true,
                'message' => 'Stock eliminado com sucesso',
            ], 200);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'status' => false,
                'message' => 'Stock não encontrado',
            ], 404);
        } catch (QueryException $exception) {
            if (in_array($exception->errorInfo[0] ?? null, ['23000', '23503'], true)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Não é possível eliminar um stock associado a produtos',
                ], 409);
            }

            report($exception);
            return response()->json([
                'status' => false,
                'message' => 'Erro ao eliminar stock',
            ], 500);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao eliminar stock',
            ], 500);
        }
    }
}
