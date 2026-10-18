<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClienteRequest;
use App\Services\ClienteServices;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Cliente',
    type: 'object',
    title: 'Cliente',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'Mwango Brain'),
        new OA\Property(property: 'nif', type: 'string', nullable: true, example: '51232453442'),
        new OA\Property(property: 'telefone', type: 'string', nullable: true, example: '937483777'),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true, example: 'mwango@gmail.com'),
        new OA\Property(property: 'Localização', type: 'string', nullable: true, example: 'Talatona'),
        new OA\Property(property: 'tipo', type: 'string', enum: ['particular', 'empresa'], example: 'empresa'),
        new OA\Property(property: 'estado', type: 'string', example: 'Activo'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'ClienteRequest',
    type: 'object',
    required: ['nome'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Mwango Brain'),
        new OA\Property(property: 'nif', type: 'string', nullable: true, example: '51232453442'),
        new OA\Property(property: 'telefone', type: 'string', nullable: true, example: '937483777'),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true, example: 'mwango@gmail.com'),
        new OA\Property(property: 'Localização', type: 'string', nullable: true, example: 'Talatona'),
        new OA\Property(property: 'tipo', type: 'string', enum: ['particular', 'empresa'], nullable: true, example: 'empresa'),
        new OA\Property(property: 'estado', type: 'string', nullable: true, example: 'Activo'),
    ]
)]
class ClienteController extends Controller
{
    public function __construct(
        private ClienteServices $clienteServices
    ) {
    }

    #[OA\Get(
        path: '/api/v1/clientes',
        summary: 'Listar clientes',
        description: 'Retorna todos os clientes cadastrados.',
        security: [['bearerAuth' => []]],
        tags: ['Clientes'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de clientes retornada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista de clientes cadastrados'),
                    new OA\Property(property: 'clientes', type: 'array', items: new OA\Items(ref: '#/components/schemas/Cliente')),
                ])
            ),
            new OA\Response(response: 404, description: 'Não existem clientes cadastrados'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(): JsonResponse
    {
        $clientes = $this->clienteServices->getAll();

        if ($clientes->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Não foram encontrados clientes cadastrados',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Lista de clientes cadastrados',
            'clientes' => $clientes,
        ], 200);
    }

    #[OA\Post(
        path: '/api/v1/clientes',
        summary: 'Cadastrar cliente',
        description: 'Cria um cliente com os dados enviados.',
        security: [['bearerAuth' => []]],
        tags: ['Clientes'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ClienteRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Cliente cadastrado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Cliente cadastrado com sucesso'),
                    new OA\Property(property: 'cliente', ref: '#/components/schemas/Cliente'),
                ])
            ),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao cadastrar cliente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(ClienteRequest $request): JsonResponse
    {
        try {
            $cliente = $this->clienteServices->create($request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Cliente cadastrado com sucesso',
                'cliente' => $cliente,
            ], 200);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao cadastrar cliente',
            ], 500);
        }
    }

    #[OA\Get(
        path: '/api/v1/clientes/{cliente}',
        summary: 'Consultar cliente',
        description: 'Retorna os dados do cliente indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Clientes'],
        parameters: [
            new OA\Parameter(name: 'cliente', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Cliente encontrado',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Cliente encontrado'),
                    new OA\Property(property: 'cliente', ref: '#/components/schemas/Cliente'),
                ])
            ),
            new OA\Response(response: 404, description: 'Cliente não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $cliente): JsonResponse
    {
        $cliente = $this->clienteServices->findOne($cliente);

        return response()->json([
            'status' => true,
            'message' => 'Cliente encontrado',
            'cliente' => $cliente,
        ], 200);
    }

    #[OA\Put(
        path: '/api/v1/clientes/{cliente}',
        summary: 'Actualizar cliente',
        description: 'Actualiza os dados do cliente indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Clientes'],
        parameters: [
            new OA\Parameter(name: 'cliente', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ClienteRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Cliente actualizado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Cliente actualizado com sucesso'),
                    new OA\Property(property: 'cliente', ref: '#/components/schemas/Cliente'),
                ])
            ),
            new OA\Response(response: 404, description: 'Cliente não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao actualizar cliente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(ClienteRequest $request, int $cliente): JsonResponse
    {
        try {
            $cliente = $this->clienteServices->update($cliente, $request->validated());

            return response()->json([
                'status' => true,
                'message' => 'Cliente actualizado com sucesso',
                'cliente' => $cliente->fresh(),
            ], 200);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'status' => false,
                'message' => 'Cliente não encontrado',
            ], 404);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao actualizar cliente',
            ], 500);
        }
    }

    #[OA\Delete(
        path: '/api/v1/clientes/{cliente}',
        summary: 'Eliminar cliente',
        description: 'Elimina o cliente indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Clientes'],
        parameters: [
            new OA\Parameter(name: 'cliente', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Cliente eliminado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Cliente eliminado com sucesso'),
                ])
            ),
            new OA\Response(response: 404, description: 'Cliente não encontrado'),
            new OA\Response(response: 500, description: 'Erro ao eliminar cliente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function destroy(int $cliente): JsonResponse
    {
        try {
            $this->clienteServices->delete($cliente);

            return response()->json([
                'status' => true,
                'message' => 'Cliente eliminado com sucesso',
            ], 200);
        } catch (ModelNotFoundException $exception) {
            return response()->json([
                'status' => false,
                'message' => 'Cliente não encontrado',
            ], 404);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao eliminar cliente',
            ], 500);
        }
    }
}
