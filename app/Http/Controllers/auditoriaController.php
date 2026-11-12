<?php

namespace App\Http\Controllers;

use App\Services\AuditoriaServices;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Auditoria',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'operacao_realizada', type: 'string', example: 'Criação de produto'),
        new OA\Property(property: 'modulo_alterado', type: 'string', example: 'Produtos'),
        new OA\Property(property: 'user_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'entidade_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
    ]
)]
class auditoriaController extends Controller
{
    public function __construct(private AuditoriaServices $auditoriaServices) {}

    #[OA\Get(
        path: '/api/v1/auditoria',
        summary: 'Listar registos de auditoria',
        security: [['bearerAuth' => []]],
        tags: ['Auditoria'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Registos de auditoria',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'movimentos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Auditoria')),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Lista de registos de auditoria',
            'movimentos' => $this->auditoriaServices->getAll(),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/auditoria/{id}',
        summary: 'Consultar registo de auditoria',
        security: [['bearerAuth' => []]],
        tags: ['Auditoria'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Registo de auditoria',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'movimento', ref: '#/components/schemas/Auditoria'),
                ])
            ),
            new OA\Response(response: 404, description: 'Registo não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $movimento = $this->auditoriaServices->getOne($id);

        if (! $movimento) {
            return response()->json([
                'status' => false,
                'message' => 'Registo de auditoria não encontrado',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'movimento' => $movimento,
        ]);
    }

    #[OA\Get(
        path: '/api/v1/auditoria/modulo/{modulo}',
        summary: 'Listar registos por módulo',
        security: [['bearerAuth' => []]],
        tags: ['Auditoria'],
        parameters: [new OA\Parameter(name: 'modulo', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'Produtos'))],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Registos do módulo',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'movimentos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Auditoria')),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function porModulo(string $modulo): JsonResponse
    {
        return response()->json([
            'status' => true,
            'movimentos' => $this->auditoriaServices->getByModule($modulo),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/auditoria/entidade/{entidade}/{id}',
        summary: 'Listar registos por entidade',
        security: [['bearerAuth' => []]],
        tags: ['Auditoria'],
        parameters: [
            new OA\Parameter(name: 'entidade', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'Produtos')),
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer', example: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Registos da entidade',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'movimentos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Auditoria')),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function porEntidade(string $entidade, int $id): JsonResponse
    {
        return response()->json([
            'status' => true,
            'movimentos' => $this->auditoriaServices->getByEntity($entidade, $id),
        ]);
    }

    #[OA\Get(
        path: '/api/v1/auditoria/utilizador/{id}',
        summary: 'Listar registos por utilizador',
        security: [['bearerAuth' => []]],
        tags: ['Auditoria'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Registos do utilizador',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'movimentos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Auditoria')),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function porUtilizador(int $id): JsonResponse
    {
        return response()->json([
            'status' => true,
            'movimentos' => $this->auditoriaServices->getByUser($id),
        ]);
    }
}
