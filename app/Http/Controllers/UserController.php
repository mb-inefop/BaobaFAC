<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Bartolomeu Nhongo'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'bartolomeunhongo@gmail.com'),
        new OA\Property(property: 'BI', type: 'string', example: '0092772LA010'),
        new OA\Property(property: 'telefone', type: 'integer', example: 927727277),
        new OA\Property(property: 'role', type: 'string', example: 'Admin', nullable: true),
        new OA\Property(property: 'estado', type: 'string', example: 'Activo'),
        new OA\Property(property: 'ultimo_login', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
class UserController extends Controller
{
    #[OA\Get(
        path: '/api/v1/users',
        summary: 'Listar todos os utilizadores',
        description: 'Retorna todos os utilizadores, do mais recente para o mais antigo.',
        security: [['bearerAuth' => []]],
        tags: ['Utilizadores'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Utilizadores retornados com sucesso, incluindo lista vazia',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista com todos os utilizadores'),
                    new OA\Property(property: 'users', type: 'array', items: new OA\Items(ref: '#/components/schemas/User')),
                ])
            ),
            new OA\Response(
                response: 401,
                description: 'Não autenticado',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: false),
                    new OA\Property(property: 'message', type: 'string', example: 'Não autenticado'),
                ])
            ),
        ]
    )]
    public function index(): JsonResponse
    {
        $users = User::orderBy('id', 'DESC')->get();
        if ($users->isEmpty()) {
            return response()->json([
                'status' => true,
                'message' => 'Nenhum utilizador foi cadastrado ainda.',
                'users' => [],
            ], 200);
        }
        if (!Auth::user()) {
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado'
            ], 401);
        }
        return response()->json([
            'status' => true,
            'message' => 'Lista com todos os utilizadores',
            'users' => $users,
        ], 200);
    }

    #[OA\Get(
        path: '/api/v1/users/{id}',
        summary: 'Mostrar um utilizador',
        security: [['bearerAuth' => []]],
        tags: ['Utilizadores'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Utilizador encontrado',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                ])
            ),
            new OA\Response(response: 404,
             description: 'Utilizador não encontrado',
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: false),
                    new OA\Property(property: "message", type: "string", example: "Utilizador não encontrado"),
                ])
            ),
            new OA\Response(response: 401,
             description: 'Não autenticado',
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: false),
                    new OA\Property(property: "message", type: "string", example: "Não autenticado"),
                ])
            ),
        ]
    )]
    public function show(User $user): JsonResponse
    {
        if (!Auth::user()) {
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado'
            ], 401);
        }
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Utilizador não encontrado',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Utilizador encontrado',
            'user' => $user,
        ], 200);
    }

    #[OA\Post(
        path: '/api/v1/users',
        summary: 'Criar utilizador',
        security: [['bearerAuth' => []]],
        tags: ['Utilizadores'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'BI', 'telefone', 'password'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Roberto Santos'),
                    new OA\Property(property: 'email', type: 'string', example: 'roberto@gmail.com'),
                    new OA\Property(property: 'BI', type: 'string', example: '0098872HA222'),
                    new OA\Property(property: 'telefone', type: 'integer', example: 927727277),
                    new OA\Property(property: 'pin_caixa', type: 'integer', example: 55555, nullable: true),
                    new OA\Property(property: 'role', type: 'string', example: 'Gerente', nullable: true),
                    new OA\Property(property: 'estado', type: 'string', example: 'Activo'),
                    new OA\Property(property: 'password', type: 'string', example: '12345678'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Utilizador criado com sucesso'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 400, description: 'Utilizador não criado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(UserRequest $UserRequest): JsonResponse
    {
        DB::beginTransaction();

        try {

            $user = User::create($UserRequest->validated());

            DB::commit();

            return response()->json([
                'status' => true,
                'user' => $user,
                'message' => 'Utilizador cadastrado com sucesso!',
            ], 201);
        } catch (\Throwable $th) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Utilizador não cadastrado',
            ], 400);
        }
    }

    #[OA\Put(
        path: '/api/v1/users/{id}',
        summary: 'Editar utilizador',
        description: 'Só é necessário enviar os campos que queres alterar. A password só muda se for enviada.',
        security: [['bearerAuth' => []]],
        tags: ['Utilizadores'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(properties: [
                new OA\Property(property: 'name', type: 'string'),
                new OA\Property(property: 'email', type: 'string'),
                new OA\Property(property: 'BI', type: 'string'),
                new OA\Property(property: 'telefone', type: 'integer'),
                new OA\Property(property: 'pin_caixa', type: 'integer', nullable: true),
                new OA\Property(property: 'role', type: 'string', nullable: true),
                new OA\Property(property: 'estado', type: 'string'),
                new OA\Property(property: 'password', type: 'string'),
            ])
        ),
        responses: [
            new OA\Response(
                response: 200,
                 description: 'Utilizador editado com sucesso',
                    content: new OA\JsonContent(
                        properties: [
                            new OA\Property(property: "status", type: "boolean", example: true),
                            new OA\Property(property: "user", ref: '#/components/schemas/User'),
                            new OA\Property(property: "message", type: "string", example: "Utilizador editado com sucesso"),
                        ])
                 ),
            new OA\Response(response: 404, description: 'Utilizador não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(UserRequest $request, User $user): JsonResponse
    {
        DB::beginTransaction();

        try {
            $data = $request->validated();

            if (!empty($data['password'])) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }

            $user->update($data);

            DB::commit();

            return response()->json([
                'status' => true,
                'user' => $user->fresh(),
                'message' => 'Utilizador editado com sucesso',
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();

            return response()->json([
                'status' => false,
                'message' => 'Utilizador não editado',
            ], 400);
        }
    }

    #[OA\Delete(
        path: '/api/v1/users/{id}',
        summary: 'Eliminar utilizador',
        security: [['bearerAuth' => []]],
        tags: ['Utilizadores'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, 
            description: 'Utilizador eliminado com sucesso',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Utilizador eliminado com sucesso"),
                    ])
            ),
            new OA\Response(
                response: 404,
                 description: 'Utilizador não encontrado',
                 content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Utilizador não encontrado"),
                    ])
            ),
            new OA\Response(
                response: 401,
                 description: 'Não autenticado',
                 content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Não autenticado"),
                    ])
            ),
        ]
    )]
    public function destroy(User $user): JsonResponse
    {
        if (!Auth::user()) {
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado'
            ], 401);
        }
        $user->delete();

        return response()->json([
            'status' => true,
            'message' => 'Utilizador eliminado com sucesso',
        ], 200);
    }
}