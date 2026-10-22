<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmpresaRequest;
use App\Services\EmpresaServices;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Empresa',
    required: ['id', 'nome', 'nif', 'endereco'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'GetTech'),
        new OA\Property(property: 'nif', type: 'string', example: '2323467544'),
        new OA\Property(property: 'endereco', type: 'string', example: 'Luanda/Talatona'),
        new OA\Property(property: 'telefone', type: 'string', example: '927727277', nullable: true),
        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'GetTech@gmail.com', nullable: true),
        new OA\Property(property: 'logo', type: 'string', example: 'logo.png', nullable: true),
    ]
)]
class EmpresaController extends Controller
{
    public function __construct(
        private EmpresaServices $empresaServices
    ) {}

    #[OA\Get(
        path: '/api/v1/empresa/{id}',
        summary: 'Consultar empresa',
        description: 'Retorna os dados da empresa indicada.',
        security: [['bearerAuth' => []]],
        tags: ['Empresa'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Dados da empresa encontrados',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Dados da Empresa'),
                    new OA\Property(property: 'Empresa', ref: '#/components/schemas/Empresa'),
                ])
            ),
            new OA\Response(response: 404, description: 'Empresa não encontrada'),
            new OA\Response(response: 401, description: 'Não autenticado'),
            new OA\Response(response: 403, description: 'Usuário não tem autorização para acessar essa rota'),
        ]
    )]
    public function show(int $id)
    {
        $empresa = $this->empresaServices->getEmpresa($id);

        return response()->json([
            'status' => true,
            'message' => 'Dados da Empresa',
            'Empresa' => $empresa,
        ], 200);
    }

    #[OA\Post(
        path: '/api/v1/empresa',
        summary: 'Cadastrar empresa',
        description: 'Cria uma empresa com os dados enviados.',
        security: [['bearerAuth' => []]],
        tags: ['Empresa'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nome', 'nif'],
                properties: [
                    new OA\Property(property: 'nome', type: 'string', minLength: 3, example: 'GetTech'),
                    new OA\Property(property: 'nif', type: 'integer', example: 2323467544),
                    new OA\Property(property: 'endereco', type: 'string', example: 'Luanda/Talatona'),
                    new OA\Property(property: 'telefone', type: 'string', example: '927727277'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'GetTech@gmail.com'),
                    new OA\Property(property: 'logo', type: 'string', example: 'logo.png'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 401,
                description: 'O controller devolve HTTP 401 mesmo quando o cadastro é concluído com sucesso.',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Empresa Cardatrada com sucesso'),
                    new OA\Property(property: 'empresa', ref: '#/components/schemas/Empresa'),
                ])
            ),
            new OA\Response(response: 422, description: 'Dados inválidos'),
         new OA\Response(response: 403, description: 'Usuário não tem autorização para acessar essa rota'),

        ]

    )]
    public function store(EmpresaRequest $EmpresaRequest)
    {
        $empresa = $this->empresaServices->create($EmpresaRequest->validated());

        return response()->json([
            'status' => true,
            'message' => 'Empresa Cardatrada com sucesso',
            'empresa' => $empresa,
        ], 401);
    }

    #[OA\Put(
        path: '/api/v1/empresa/{id}',
        summary: 'Actualizar empresa',
        description: 'Actualiza os dados da empresa indicada.',
        security: [['bearerAuth' => []]],
        tags: ['Empresa'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['nome', 'nif'],
                properties: [
                    new OA\Property(property: 'nome', type: 'string', minLength: 3, example: 'GetTech'),
                    new OA\Property(property: 'nif', type: 'integer', example: 2323467544),
                    new OA\Property(property: 'endereco', type: 'string', example: 'Luanda/Talatona'),
                    new OA\Property(property: 'telefone', type: 'string', example: '927727277'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', maxLength: 255, example: 'GetTech@gmail.com'),
                    new OA\Property(property: 'logo', type: 'string', example: 'logo.png'),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Dados da empresa actualizados',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Dados da Empresa actualizados'),
                ])
            ),
            new OA\Response(response: 404, description: 'Empresa não encontrada'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
            new OA\Response(response: 403, description: 'Usuário não tem autorização para acessar essa rota'),
        ]
    )]
    public function update(EmpresaRequest $empresaRequest, int $id)
    {
        $empresa = $this->empresaServices->update($id, $empresaRequest->validated());

        return response()->json([
            'status' => true,
            'message' => 'Dados da Empresa actualizados',
        ], 200);
    }
}
