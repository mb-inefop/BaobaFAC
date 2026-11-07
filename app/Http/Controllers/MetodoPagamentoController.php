<?php

namespace App\Http\Controllers;

use App\Http\Requests\MetodoPagamentoRequest;
use App\Services\MetodoPagamentoService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MetodoPagamento',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'Dinheiro'),
        new OA\Property(property: 'codigo', type: 'string', example: 'dinheiro'),
        new OA\Property(property: 'estado', type: 'string', enum: ['activo', 'inactivo'], example: 'activo'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'MetodoPagamentoRequest',
    type: 'object',
    required: ['nome', 'codigo', 'estado'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Dinheiro'),
        new OA\Property(property: 'codigo', type: 'string', example: 'dinheiro'),
        new OA\Property(property: 'estado', type: 'string', enum: ['activo', 'inactivo'], example: 'activo'),
    ]
)]
class MetodoPagamentoController extends Controller
{
    public function __construct(private MetodoPagamentoService $metodoPagamentoServices) {}

    #[OA\Get(path: '/api/v1/metodos-pagamento', summary: 'Listar métodos de pagamento', security: [['bearerAuth' => []]], tags: ['Métodos de Pagamento'], responses: [new OA\Response(response: 200, description: 'Métodos de pagamento', content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'boolean', example: true), new OA\Property(property: 'metodos_pagamento', type: 'array', items: new OA\Items(ref: '#/components/schemas/MetodoPagamento'))])), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Lista de métodos de pagamento',
            'metodos_pagamento' => $this->metodoPagamentoServices->getAll(),
        ]);
    }

    #[OA\Post(path: '/api/v1/metodos-pagamento', summary: 'Criar método de pagamento', security: [['bearerAuth' => []]], tags: ['Métodos de Pagamento'], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/MetodoPagamentoRequest')), responses: [new OA\Response(response: 201, description: 'Método criado'), new OA\Response(response: 422, description: 'Dados inválidos'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function store(MetodoPagamentoRequest $request): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Método de pagamento criado com sucesso.',
            'metodo_pagamento' => $this->metodoPagamentoServices->create($request->validated()),
        ], 201);
    }

    #[OA\Get(path: '/api/v1/metodos-pagamento/{metodo}', summary: 'Consultar método de pagamento', security: [['bearerAuth' => []]], tags: ['Métodos de Pagamento'], parameters: [new OA\Parameter(name: 'metodo', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Método encontrado'), new OA\Response(response: 404, description: 'Método não encontrado'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function show(int $metodo): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Dados do método de pagamento',
            'metodo_pagamento' => $this->metodoPagamentoServices->findOne($metodo),
        ]);
    }

    #[OA\Put(path: '/api/v1/metodos-pagamento/{metodo}', summary: 'Actualizar método de pagamento', security: [['bearerAuth' => []]], tags: ['Métodos de Pagamento'], parameters: [new OA\Parameter(name: 'metodo', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/MetodoPagamentoRequest')), responses: [new OA\Response(response: 200, description: 'Método actualizado'), new OA\Response(response: 404, description: 'Método não encontrado'), new OA\Response(response: 422, description: 'Dados inválidos'), new OA\Response(response: 401, description: 'Não autenticado')])]
    #[OA\Patch(path: '/api/v1/metodos-pagamento/{metodo}', summary: 'Actualizar parcialmente método de pagamento', security: [['bearerAuth' => []]], tags: ['Métodos de Pagamento'], parameters: [new OA\Parameter(name: 'metodo', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/MetodoPagamentoRequest')), responses: [new OA\Response(response: 200, description: 'Método actualizado'), new OA\Response(response: 404, description: 'Método não encontrado'), new OA\Response(response: 422, description: 'Dados inválidos'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function update(MetodoPagamentoRequest $request, int $metodo): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Método de pagamento actualizado com sucesso.',
            'metodo_pagamento' => $this->metodoPagamentoServices->update($metodo, $request->validated()),
        ]);
    }
}
