<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnidadeMedidaRequest;
use App\Services\UnidadeMedidaServices;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\QueryException;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UnidadeMedida',
    type: 'object',
    title: 'Unidade de medida',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'Quilograma'),
        new OA\Property(property: 'sigla', type: 'string', example: 'kg'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'UnidadeMedidaRequest',
    type: 'object',
    required: ['nome', 'sigla'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', maxLength: 255, example: 'Quilograma'),
        new OA\Property(property: 'sigla', type: 'string', maxLength: 10, example: 'kg'),
    ]
)]
class UnidadeMedidaController extends Controller
{
    public function __construct(
        private UnidadeMedidaServices $unidadeMedidaServices
    ) {
    }

    #[OA\Get(
        path: '/api/v1/unidades-medidas',
        summary: 'Listar unidades de medida',
        description: 'Retorna todas as unidades de medida, da mais recente para a mais antiga.',
        security: [['bearerAuth' => []]],
        tags: ['Unidades de medida'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de unidades de medida retornada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista de unidades de medida cadastradas'),
                    new OA\Property(property: 'unidades_medida', type: 'array', items: new OA\Items(ref: '#/components/schemas/UnidadeMedida')),
                ])
            ),
            new OA\Response(response: 404, description: 'Não existem unidades de medida cadastradas'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(): JsonResponse
    {
        $unidadesMedida = $this->unidadeMedidaServices->getAll();

        if ($unidadesMedida->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Não foram encontradas unidades de medida',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lista de unidades de medida cadastradas',
            'unidades_medida' => $unidadesMedida,
        ], 200);
    }

    #[OA\Post(
        path: '/api/v1/unidades-medidas',
        summary: 'Cadastrar unidade de medida',
        description: 'Cria uma unidade de medida com nome e sigla únicos.',
        security: [['bearerAuth' => []]],
        tags: ['Unidades de medida'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UnidadeMedidaRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Unidade de medida cadastrada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Unidade de medida cadastrada com sucesso'),
                    new OA\Property(property: 'unidade_medida', ref: '#/components/schemas/UnidadeMedida'),
                ])
            ),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao cadastrar unidade de medida'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(UnidadeMedidaRequest $request): JsonResponse
    {
        try {
            $unidadeMedida = $this->unidadeMedidaServices->create($request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Unidade de medida cadastrada com sucesso',
                'unidade_medida' => $unidadeMedida,
            ], 200);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao cadastrar unidade de medida',
            ], 500);
        }
    }

    #[OA\Get(
        path: '/api/v1/unidades-medidas/{unidadeMedida}',
        summary: 'Consultar unidade de medida',
        description: 'Retorna os dados da unidade de medida indicada.',
        security: [['bearerAuth' => []]],
        tags: ['Unidades de medida'],
        parameters: [
            new OA\Parameter(name: 'unidadeMedida', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Unidade de medida encontrada',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Unidade de medida encontrada'),
                    new OA\Property(property: 'unidade_medida', ref: '#/components/schemas/UnidadeMedida'),
                ])
            ),
            new OA\Response(response: 404, description: 'Unidade de medida não encontrada'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $unidadeMedida): JsonResponse
    {
        $unidadeMedida = $this->unidadeMedidaServices->findOne($unidadeMedida);

        return response()->json([
            'status' => true,
            'message' => 'Unidade de medida encontrada',
            'unidade_medida' => $unidadeMedida,
        ], 200);
    }

    #[OA\Put(
        path: '/api/v1/unidades-medidas/{unidadeMedida}',
        summary: 'Actualizar unidade de medida',
        description: 'Actualiza o nome e a sigla da unidade de medida indicada.',
        security: [['bearerAuth' => []]],
        tags: ['Unidades de medida'],
        parameters: [
            new OA\Parameter(name: 'unidadeMedida', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/UnidadeMedidaRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Unidade de medida actualizada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Unidade de medida actualizada com sucesso'),
                    new OA\Property(property: 'unidade_medida', ref: '#/components/schemas/UnidadeMedida'),
                ])
            ),
            new OA\Response(response: 404, description: 'Unidade de medida não encontrada'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao actualizar unidade de medida'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(UnidadeMedidaRequest $request, int $unidadeMedida): JsonResponse
    {
        try {
            $unidadeMedida = $this->unidadeMedidaServices->update($unidadeMedida, $request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Unidade de medida actualizada com sucesso',
                'unidade_medida' => $unidadeMedida->fresh(),
            ], 200);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'status' => false,
                'message' => 'Unidade de medida não encontrada',
            ], 404);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao actualizar unidade de medida',
            ], 500);
        }
    }

    #[OA\Delete(
        path: '/api/v1/unidades-medidas/{unidadeMedida}',
        summary: 'Eliminar unidade de medida',
        description: 'Elimina a unidade de medida indicada, desde que não esteja associada a um produto.',
        security: [['bearerAuth' => []]],
        tags: ['Unidades de medida'],
        parameters: [
            new OA\Parameter(name: 'unidadeMedida', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Unidade de medida eliminada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Unidade de medida eliminada com sucesso'),
                ])
            ),
            new OA\Response(response: 404, description: 'Unidade de medida não encontrada'),
            new OA\Response(response: 409, description: 'A unidade de medida está associada a produtos'),
            new OA\Response(response: 500, description: 'Erro ao eliminar unidade; pode estar associada a um produto'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function destroy(int $unidadeMedida): JsonResponse
    {
        try {
            $this->unidadeMedidaServices->delete($unidadeMedida);

            return response()->json([
                'status' => true,
                'message' => 'Unidade de medida eliminada com sucesso',
            ], 200);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'status' => false,
                'message' => 'Unidade de medida não encontrada',
            ], 404);
        } catch (QueryException $exception) {
            if (in_array($exception->errorInfo[0] ?? null, ['23000', '23503'], true)) {
                return response()->json([
                    'status' => false,
                    'message' => 'Não é possível eliminar uma unidade de medida associada a produtos',
                ], 409);
            }

            report($exception);
            return response()->json([
                'status' => false,
                'message' => 'Erro ao eliminar unidade de medida',
            ], 500);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao eliminar unidade de medida',
            ], 500);
        }
    }
}
