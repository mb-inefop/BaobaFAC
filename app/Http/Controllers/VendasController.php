<?php

namespace App\Http\Controllers;

use App\Http\Requests\VendaItemRequest;
use App\Http\Requests\VendasRequest;
use App\Services\VendaServices;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Vendas',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(
            property: 'codigo_venda',
            type: 'string',
            example: 'VEN-550E8400-E29B-41D4-A716-446655440000',
            description: 'Gerado automaticamente pelo backend.'
        ),
        new OA\Property(property: 'cliente_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(property: 'user_id', type: 'integer', nullable: true, example: 1),
        new OA\Property(
            property: 'subtotal',
            type: 'number',
            format: 'float',
            example: 1000.00,
            description: 'Calculado pelo backend com base nos itens da venda.'
        ),
        new OA\Property(
            property: 'desconto_total',
            type: 'number',
            format: 'float',
            example: 50.00,
            description: 'Calculado pelo backend durante o processamento dos itens.'
        ),
        new OA\Property(
            property: 'total_iva',
            type: 'number',
            format: 'float',
            example: 140.00,
            description: 'Calculado pelo backend com base no IVA dos itens.'
        ),
        new OA\Property(
            property: 'total',
            type: 'number',
            format: 'float',
            example: 1090.00,
            description: 'Calculado pelo backend.'
        ),
        new OA\Property(
            property: 'estado',
            type: 'string',
            enum: ['pendente', 'concluida', 'cancelada'],
            example: 'pendente',
            description: 'Inicializado como pendente pelo backend.'
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'VendaItens',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'venda_id', type: 'integer', example: 1),
        new OA\Property(property: 'produto_id', type: 'integer', example: 1),
        new OA\Property(property: 'quantidade', type: 'integer', example: 2),
        new OA\Property(
            property: 'preco_unitario',
            type: 'number',
            format: 'float',
            example: 500.00,
            description: 'Preço unitário do produto no momento da venda.'
        ),
        new OA\Property(
            property: 'desconto',
            type: 'number',
            format: 'float',
            example: 50.00,
            description: 'Desconto aplicado ao item. Por defeito é 0.'
        ),
        new OA\Property(
            property: 'taxa_iva',
            type: 'number',
            format: 'float',
            example: 14.00,
            description: 'Percentagem de IVA aplicada ao item.'
        ),
        new OA\Property(
            property: 'valor_iva',
            type: 'number',
            format: 'float',
            example: 133.00,
            description: 'Calculado pelo backend com base na taxa de IVA.'
        ),
        new OA\Property(
            property: 'subtotal',
            type: 'number',
            format: 'float',
            example: 950.00,
            description: 'Calculado pelo backend (quantidade x preço unitário - desconto).'
        ),
        new OA\Property(
            property: 'total',
            type: 'number',
            format: 'float',
            example: 1083.00,
            description: 'Calculado pelo backend (subtotal + valor do IVA).'
        ),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'CriarVendaRequest',
    type: 'object',
    description: 'Inicia uma venda pendente. O cliente e os itens são opcionais; os itens enviados ficam reservados no stock. A factura só é emitida após confirmação integral do pagamento.',
    properties: [
        new OA\Property(
            property: 'cliente_id',
            type: 'integer',
            nullable: true,
            example: 1,
            description: 'Identificador do cliente. Opcional para vendas sem cliente associado.'
        ),

        new OA\Property(
            property: 'itens',
            type: 'array',
            minItems: 1,
            description: 'Lista opcional de produtos que compõem a venda. Se enviada, deve conter pelo menos um item; as quantidades são reservadas no stock.',
            items: new OA\Items(
                type: 'object',
                required: ['produto_id', 'quantidade'],
                properties: [
                    new OA\Property(
                        property: 'produto_id',
                        type: 'integer',
                        example: 10,
                        description: 'Identificador do produto.'
                    ),

                    new OA\Property(
                        property: 'quantidade',
                        type: 'integer',
                        example: 2,
                        description: 'Quantidade do produto a adicionar à venda. Deve ser superior a zero.'
                    ),

                    new OA\Property(
                        property: 'desconto',
                        type: 'number',
                        example: 10,
                        description: 'Percentagem de desconto opcional entre 0 e 100.'
                    ),
                ]
            )
        ),
    ]
)]

#[OA\Schema(
    schema: 'ActualizarVendaRequest',
    type: 'object',
    description: 'Permite actualizar o cliente ou cancelar uma venda que ainda esteja pendente.',
    properties: [
        new OA\Property(
            property: 'cliente_id',
            type: 'integer',
            nullable: true,
            example: 1,
            description: 'Identificador do cliente; opcional.'
        ),
        new OA\Property(
            property: 'estado',
            type: 'string',
            enum: ['cancelada'],
            description: 'Para cancelar uma venda pendente.'
        ),
    ]
)]
#[OA\Schema(
    schema: 'ActualizarVendaitemRequest',
    type: 'object',
    description: 'Permite actualizar o item de uma venda que ainda esteja pendente.',
    properties: [
  
        new OA\Property(
            property: 'item_id',
            type: 'integer',
            nullable: false,
            example: 1,
            description: 'Identificador do Item da Vendas.'
        ),
        new OA\Property(
            property: 'quantidade',
            type: 'integer',
            example:1,
            description: 'Quantidade do produto.'
        ),
    ]
)]
class VendasController extends Controller
{
    public function __construct(private VendaServices $vendasService) {}

    #[OA\Get(
        path: '/api/v1/vendas',
        summary: 'Listar vendas',
        description: 'Retorna todas as vendas registadas, da mais recente para a mais antiga.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de vendas retornada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista de vendas realizadas'),
                    new OA\Property(property: 'vendas', type: 'array', items: new OA\Items(ref: '#/components/schemas/Vendas')),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Lista de vendas realizadas',
            'vendas' => $this->vendasService->getAll(),
        ]);
    }
    #[OA\Get(
        path: '/api/v1/vendas/{id}/itens',
        summary: 'Listar itens de uma venda',
        description: 'Retorna todos os itens associados à venda indicada.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de itens da venda retornada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista de itens da venda'),
                    new OA\Property(property: 'itens', type: 'array', items: new OA\Items(ref: '#/components/schemas/VendaItens')),
                ])
            ),
            new OA\Response(response: 404, description: 'Venda não encontrada'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function getAllItens(int $id): JsonResponse
    {
        $itens = $this->vendasService->getAllItens($id);

        return response()->json([
            'status' => true,
            'message' => 'Lista de itens da venda',
            'itens' => $itens,
        ]);
    }

    #[OA\Get(
        path: '/api/v1/vendas/{id}',
        summary: 'Consultar venda',
        description: 'Retorna os dados da venda indicada.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Venda encontrada',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Dados da venda'),
                    new OA\Property(property: 'venda', ref: '#/components/schemas/Vendas'),
                ])
            ),
            new OA\Response(response: 404, description: 'Venda não encontrada'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function show(int $id): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Dados da venda',
            'venda' => $this->vendasService->findOne($id),
        ]);
    }

    #[OA\Post(
        path: '/api/v1/vendas',
        summary: 'Registar venda',
        description: 'Inicia uma venda pendente e associa-a ao utilizador autenticado. Itens enviados são reservados; totais são recalculados. O código, estado e valores são geridos pelo backend.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(ref: '#/components/schemas/CriarVendaRequest')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Venda registada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Venda registada com sucesso'),
                    new OA\Property(property: 'venda', ref: '#/components/schemas/Vendas'),
                ])
            ),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function store(VendasRequest $request): JsonResponse
    {
        $venda = $this->vendasService->create($request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Venda registada com sucesso',
            'venda' => $venda,
        ], 201);
    }

    #[OA\Put(
        path: '/api/v1/vendas/{id}',
        summary: 'Actualizar venda',
        description: 'Actualiza o cliente ou cancela uma venda pendente. Os valores comerciais são calculados pelo backend.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ActualizarVendaRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Venda actualizada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Venda actualizada com sucesso'),
                    new OA\Property(property: 'venda', ref: '#/components/schemas/Vendas'),
                ])
            ),
            new OA\Response(response: 404, description: 'Venda não encontrada'),
            new OA\Response(response: 422, description: 'Dados inválidos ou venda não pendente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function update(VendasRequest $request, int $id): JsonResponse
    {
        $venda = $this->vendasService->update($id, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'Venda actualizada com sucesso',
            'venda' => $venda,
        ]);
    }
       #[OA\Put(
        path: '/api/v1/vendas/{id}/itens',
        summary: 'Actualizar Item de venda',
        description: 'Actualiza o cliente ou cancela uma venda pendente. Os valores comerciais são calculados pelo backend.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), description:'id da venda'),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ActualizarVendaitemRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Item actualizada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Item actualizada com sucesso'),
                    new OA\Property(property: 'venda', ref: '#/components/schemas/Vendas'),
                ])
            ),
            new OA\Response(response: 404, description: 'Item não encontrada'),
            new OA\Response(response: 422, description: 'Dados inválidos ou venda não pendente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]

    public function itemUpdate(VendaItemRequest $request, int $id): JsonResponse
    {
        $item = $this->vendasService->itemUpdate($id, $request->validated());
        return response()->json([
            'status'=> true,
            'message'=>'itens actualizado com sucesso',
            'item' => $item
        ]);

    }

    #[OA\Post(
        path: '/api/v1/vendas/{id}/concluir',
        summary: 'Concluir venda',
        description: 'Conclui apenas uma venda integralmente paga, converte as reservas em saídas de stock e emite a factura na mesma transacção.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Venda concluída com sucesso'),
            new OA\Response(response: 404, description: 'Venda ou stock não encontrado'),
            new OA\Response(response: 422, description: 'Venda sem itens, sem pagamento integral, já concluída ou reserva/stock inconsistente'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function concluir(int $id): JsonResponse
    {
        $venda = $this->vendasService->concluirVenda($id);

        return response()->json([
            'status' => true,
            'message' => 'Venda concluída com sucesso.',
            'venda' => $venda,
        ]);
    }
  #[OA\Delete(
        path: '/api/v1/Vendas/{id}/itens',
        summary: 'Eliminar item de uma Venda',
        description: 'Eliminar um item vinculado a uma venda ',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'item eliminado com sucesso.',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Item iliminado com sucesso'),
                ])
            ),
            new OA\Response(response: 404, description: 'item não encontrada'),
            new OA\Response(response: 422, description: 'Venda não pendente, factura emitida ou pagamento confirmado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function itemdestroy(int $id){
        $this->vendasService->destroyItem($id);

        return response()->json([
            'status'=> true,
            'message'=>'item eliminado com sucesso.'
        ]);
    }
    #[OA\Delete(
        path: '/api/v1/vendas/{id}',
        summary: 'Cancelar venda pendente',
        description: 'Cancela uma venda pendente sem eliminar o histórico. Liberta as reservas, cancela pagamentos pendentes e facturas em rascunho. Pagamentos confirmados exigem estorno; vendas concluídas ou com factura emitida não podem ser eliminadas.',
        security: [['bearerAuth' => []]],
        tags: ['Vendas'],
        parameters: [
            new OA\Parameter(name: 'id', in: 'path', required: true, schema: new OA\Schema(type: 'integer')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Venda cancelada e histórico preservado',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Venda cancelada com sucesso'),
                ])
            ),
            new OA\Response(response: 404, description: 'Venda não encontrada'),
            new OA\Response(response: 422, description: 'Venda não pendente, factura emitida ou pagamento confirmado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $this->vendasService->delete($id);

        return response()->json([
            'status' => true,
            'message' => 'Venda cancelada com sucesso',
        ]);
    }
}
