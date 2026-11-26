<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Services\UserServices;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Bartolomeu Nhongo'),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'bartolomeunhongo@gmail.com'),
        new OA\Property(property: 'BI', type: 'string', example: '0092772LA010'),
        new OA\Property(property: 'telefone', type: 'integer', example: 927727277),
        new OA\Property(property: 'estado', type: 'string', example: 'Activo'),
        new OA\Property(property: 'ultimo_login', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
class UserController extends Controller
{

    public function __construct(
        private UserServices $userServices
    ){}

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
   
         $users = $this->userServices->getAll();
        return response()->json([
            'status' => true,
            'message' => $users->isEmpty()
                ? 'Ainda não foram cadastrados utilizadores'
                : 'Lista de utilizadores cadastrados',
            'users' => $users,
            'role' => $users->map(fn ($user) => $user->getRoleNames()),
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
            new OA\Response(
                response: 404,
                description: 'Utilizador não encontrado',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Utilizador não encontrado"),
                    ]
                )
            )
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $user = $this->userServices->findOne($id);

        return response()->json([
            'status' => true,
            'message' => 'Utilizador encontrado',
            'user' => $user,
            'role' => $user->getRoleNames(),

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
                    new OA\Property(property: 'role', type: 'role', example: 'admin'),               
                    new OA\Property(property: 'estado', type: 'string', example: 'Activo'),
                    new OA\Property(property: 'password', type: 'string', example: '12345678'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Utilizador criado com sucesso'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao criar utilizador'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(UserRequest $UserRequest): JsonResponse
    {
            $user = $this->userServices->create($UserRequest->validated());

            return response()->json([
                'status' => true,
                'user' => $user,
                'role' =>$user->getRoleNames(),
                'message' => 'Utilizador cadastrado com sucesso!',
            ], 201);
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
                new OA\Property(property: 'role', type: 'role'),               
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
                    ]
                )
            ),
            new OA\Response(response: 404, description: 'Utilizador não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao actualizar utilizador'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(UserRequest $request,int $id): JsonResponse
    {
            $user = $this->userServices->update($id, $request->validated(),);

            return response()->json([
                'status' => true,
                'user' => $user->fresh(),
                 'role' =>$user->getRoleNames(),
                'message' => 'Utilizador editado com sucesso',
            ], 200);
    }

    #[OA\Post(
        path: '/api/v1/users/{user}/authorization-credential/qr-code',
        summary: 'Emitir ou regenerar QR Code de autorização',
        description: 'Gera uma nova credencial aleatória, substitui o hash anterior e devolve exclusivamente o QR Code SVG. Administradores podem emitir para qualquer utilizador elegível; gestores podem emitir para si próprios.',
        security: [['bearerAuth' => []]],
        tags: ['Utilizadores'],
        parameters: [
            new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'QR Code SVG da credencial emitida',
                content: new OA\MediaType(
                    mediaType: 'image/svg+xml',
                    schema: new OA\Schema(type: 'string', format: 'binary')
                )
            ),
            new OA\Response(response: 403, description: 'Utilizador autenticado não pode emitir esta credencial'),
            new OA\Response(response: 422, description: 'Utilizador inactivo ou sem role autorizada'),
            new OA\Response(response: 404, description: 'Utilizador não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function authorizationCredentialQrCode(Request $request, int $user): Response
    {
        $this->assertCanManageQrCode($request, $user);
        $result = $this->userServices->emitAuthorizationCredential($user);
        $svg = QrCode::format('svg')->size(300)->generate($result['credencial']);

        return response($svg, 200)->header('Content-Type', 'image/svg+xml');
    }

    private function assertCanManageQrCode(Request $request, int $id): void
    {
        $authenticatedUser = $request->user();

        if (! $authenticatedUser || (
            (int) $authenticatedUser->id !== $id
            && ! $authenticatedUser->hasRole('admin')
        )) {
            abort(403, 'Não tem permissão para gerir esta credencial.');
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
            new OA\Response(
                response: 200,
                description: 'Utilizador eliminado com sucesso',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Utilizador eliminado com sucesso"),
                    ]
                )
            ),
            new OA\Response(
                response: 404,
                description: 'Utilizador não encontrado',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Utilizador não encontrado"),
                    ]
                )
            )
            
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->userServices->delete($id);

        return response()->json([
            'status' => true,
            'message' => 'Utilizador eliminado com sucesso',
        ], 200);
    }
}