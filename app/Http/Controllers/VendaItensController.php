<?php

namespace App\Http\Controllers;

use App\Http\Requests\VendaItemRequest;
use App\Services\VendaItemServices;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'VendaItem',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'venda_id', type: 'integer', example: 1),
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'descricao_produto', type: 'string', nullable: true, example: 'Produto Exemplo'),
        new OA\Property(property: 'codigo_produto', type: 'string', nullable: true, example: 'PRD-001'),
        new OA\Property(property: 'quantidade', type: 'integer', example: 2),
        new OA\Property(property: 'preco_unitario', type: 'number', format: 'float', example: 100.00),
        new OA\Property(property: 'desconto', type: 'number', format: 'float', example: 10.00, description: 'Percentagem de desconto informada pelo operador.'),
        new OA\Property(property: 'taxa_iva', type: 'number', format: 'float', example: 14.00),
        new OA\Property(property: 'valor_iva', type: 'number', format: 'float', example: 25.20),
        new OA\Property(property: 'subtotal', type: 'number', format: 'float', example: 200.00, description: 'Valor antes do desconto.'),
        new OA\Property(property: 'total', type: 'number', format: 'float', example: 205.20, description: 'Valor após desconto e IVA.'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'VendaItemRequest',
    type: 'object',
    description: 'Dados fornecidos para adicionar um item. Os valores comerciais são obtidos/calculados pelo backend.',
    required: ['venda_id', 'produto_id', 'quantidade'],
    properties: [
        new OA\Property(property: 'venda_id', type: 'integer', example: 1),
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'desconto', type: 'number', format: 'float', minimum: 0, maximum: 100, example: 10.00, description: 'Percentagem de desconto opcional entre 0 e 100.'),
    ]
)]
#[OA\Schema(
    schema: 'ActualizarVendaItemRequest',
    type: 'object',
    required: ['produto_id', 'quantidade'],
    description: 'Actualiza o produto ou a quantidade de um item pendente; os valores comerciais são recalculados.',
    properties: [
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'desconto', type: 'number', format: 'float', minimum: 0, maximum: 100, example: 10.00, description: 'Percentagem de desconto opcional entre 0 e 100.'),
    ]
)]
#[OA\Schema(
    schema: 'VendaItemPatchRequest',
    type: 'object',
    properties: [
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'integer', minimum: 1, example: 2),
        new OA\Property(property: 'desconto', type: 'number', format: 'float', minimum: 0, maximum: 100, example: 10.00, description: 'Percentagem de desconto opcional entre 0 e 100.'),
    ]
)]
class VendaItensController extends Controller
{
    public function __construct(private VendaItemServices $vendaItemServices) {}

    #[OA\Get(
        path: '/api/v1/venda-itens',
        summary: 'Listar itens de venda',
        description: 'Retorna os itens de venda registados, do mais recente para o mais antigo.',
        security: [['bearerAuth' => []]],
        tags: ['Itens de venda'],
        responses: [
            new OA\Response(response: 200, description: 'Lista de itens de venda', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'status', type: 'boolean', example: true),
                new OA\Property(property: 'venda_itens', type: 'array', items: new OA\Items(ref: '#/components/schemas/VendaItem')),
            ])),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'venda_itens' => $this->vendaItemServices->getAll(),
        ]);
    }

    #[OA\Post(
        path: '/api/v1/venda-itens',
        summary: 'Registar item de venda',
        description: 'Associa um produto a uma venda pendente e reserva a quantidade no stock. O preço e a taxa de IVA vêm do produto; os valores do item e os totais da venda são calculados pelo backend.',
        security: [['bearerAuth' => []]],
        tags: ['Itens de venda'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/VendaItemRequest')),
        responses: [
            new OA\Response(response: 201, description: 'Item de venda registado', content: new OA\JsonContent(properties: [
                new OA\Property(property: 'status', type: 'boolean', example: true),
                new OA\Property(property: 'venda_item', ref: '#/components/schemas/VendaItem'),
            ])),
            new OA\Response(response: 404, description: 'Venda ou produto não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos, produto indisponível ou stock insuficiente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(VendaItemRequest $request): JsonResponse
    {
        $vendaItem = $this->vendaItemServices->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Item de venda registado com sucesso.',
            'venda_item' => $vendaItem,
        ], 201);
    }

    #[OA\Get(
        path: '/api/v1/venda-itens/{id}',
        summary: 'Consultar item de venda',
        description: 'Retorna o item de venda indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Itens de venda'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Item de venda encontrado'),
            new OA\Response(response: 404, description: 'Item de venda não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $id): JsonResponse
    {
        return response()->json([
            'status' => true,
            'venda_item' => $this->vendaItemServices->findOne($id),
        ]);
    }

    #[OA\Put(
        path: '/api/v1/venda-itens/{id}',
        summary: 'Actualizar item de venda',
        description: 'Actualiza o produto, a quantidade ou o desconto de um item de venda pendente; as reservas são ajustadas e os valores comerciais são recalculados.',
        security: [['bearerAuth' => []]],
        tags: ['Itens de venda'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/ActualizarVendaItemRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Item de venda actualizado'),
            new OA\Response(response: 404, description: 'Item de venda não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos ou venda não pendente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    #[OA\Patch(
        path: '/api/v1/venda-itens/{id}',
        summary: 'Actualizar parcialmente item de venda',
        description: 'Actualiza parcialmente um item de venda pendente; as reservas são ajustadas e os valores comerciais são recalculados.',
        security: [['bearerAuth' => []]],
        tags: ['Itens de venda'],
        parameters: [new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/VendaItemPatchRequest')),
        responses: [
            new OA\Response(response: 200, description: 'Item de venda actualizado'),
            new OA\Response(response: 404, description: 'Item de venda não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos ou venda não pendente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(VendaItemRequest $request, int $id): JsonResponse
    {
        $vendaItem = $this->vendaItemServices->update($id, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Item de venda actualizado com sucesso.',
            'venda_item' => $vendaItem,
        ]);
    }

    #[OA\Delete(
        path: '/api/v1/venda-itens/{id}',
        summary: 'Remover ou reduzir item de venda',
        description: 'O ID da rota identifica a venda; o campo id no corpo identifica o produto. Sem quantidade remove todas as unidades desse produto da venda. Com quantidade reduz essa quantidade. Exige credencial QR de administrador ou gerente activo.',
        security: [['bearerAuth' => []]],
        tags: ['Itens de venda'],
        parameters: [new OA\Parameter(
            name: 'id',
            in: 'path',
            required: true,
            description: 'ID da venda que contém o produto.',
            schema: new OA\Schema(type: 'integer')
        )],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['credencial', 'id'],
            properties: [
                new OA\Property(property: 'credencial', type: 'string', minLength: 32, example: 'CredencialSecretaDoQRCode'),
                new OA\Property(property: 'id', type: 'integer', example: 1, description: 'ID do produto a remover da venda.'),
                new OA\Property(property: 'quantidade', type: 'integer', minimum: 1, example: 1, description: 'Quantidade de unidades a remover. Se omitida, remove todas as unidades do produto na venda.'),
                new OA\Property(property: 'motivo', type: 'string', nullable: true, example: 'Produto registado incorretamente'),
            ]
        )),
        responses: [
            new OA\Response(response: 200, description: 'Item removido ou quantidade reduzida com autorização'),
            new OA\Response(response: 404, description: 'Item de venda não encontrado'),
            new OA\Response(response: 422, description: 'Credencial inválida, quantidade indisponível ou venda que não permite alterações'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function destroy(VendaItemRequest $request, int $id): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->vendaItemServices->delete(
            $id,
            (int) $validated['id'],
            $validated['credencial'],
            isset($validated['quantidade']) ? (int) $validated['quantidade'] : null,
            $validated['motivo'] ?? null
        );

        return response()->json([
            'status' => true,
            'message' => $result['quantidade_restante'] > 0
                ? 'Quantidade do item reduzida com sucesso.'
                : 'Item removido da venda com sucesso.',
            'data' => [
                'item_id' => $result['item_id'],
                'item_ids' => $result['item_ids'],
                'venda_id' => $result['venda_id'],
                'produto_id' => $result['produto_id'],
                'quantidade_removida' => $result['quantidade_removida'],
                'quantidade_restante' => $result['quantidade_restante'],
                'autorizado_por' => $result['autorizado_por'],
            ],
        ]);
    }
}
