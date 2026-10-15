<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProdutoRequest;
use App\Models\Produtos;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Produto',
    type: 'object',
    title: 'Produto',
    description: 'Schema de um produto do sistema de facturação',
    properties: [
        new OA\Property(
            property: 'id',
            type: 'integer',
            format: 'int64',
            example: 1
        ),
        new OA\Property(
            property: 'nome',
            type: 'string',
            example: 'Gasosa'
        ),
        new OA\Property(
            property: 'descrição',
            type: 'string',
            example: 'Gasosa de 350 ml'
        ),
        new OA\Property(
            property: 'marca',
            type: 'string',
            nullable: true,
            example: 'Coca-Cola'
        ),
        new OA\Property(
            property: 'codigo_produto',
            type: 'string',
            example: 'PROD-0001'
        ),
        new OA\Property(
            property: 'codigo_barra',
            type: 'string',
            nullable: true,
            example: '5601234567890'
        ),
        new OA\Property(
            property: 'preço_compra',
            type: 'number',
            format: 'float',
            example: 150.00
        ),
        new OA\Property(
            property: 'preço_venda',
            type: 'number',
            format: 'float',
            example: 200.00
        ),
        new OA\Property(
            property: 'id_categoria',
            type: 'integer',
            format: 'int64',
            example: 1
        ),
        new OA\Property(
            property: 'IVA',
            type: 'number',
            format: 'float',
            example: 14.00
        ),
        new OA\Property(
            property: 'id_unidade',
            type: 'integer',
            format: 'int64',
            example: 1
        ),
        new OA\Property(
            property: 'id_stock',
            type: 'integer',
            format: 'int64',
            example: 1
        ),
        new OA\Property(
            property: 'min_stock',
            type: 'number',
            format: 'float',
            example: 10.000
        ),
        new OA\Property(
            property: 'estado',
            type: 'string',
            enum: ['activo', 'inactivo'],
            example: 'activo'
        ),
        new OA\Property(
            property: 'created_at',
            type: 'string',
            format: 'date-time',
            example: '2026-10-15T10:30:00+01:00'
        ),
        new OA\Property(
            property: 'updated_at',
            type: 'string',
            format: 'date-time',
            example: '2026-10-15T10:30:00+01:00'
        ),
    ]
)]
#[OA\Schema(
    schema: 'ProdutoRequest',
    type: 'object',
    required: [
        'nome',
        'descrição',
        'codigo_produto',
        'preço_compra',
        'preço_venda',
        'id_categoria',
        'IVA',
        'id_unidade',
        'id_stock',
        'min_stock',
    ],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Gasosa'),
        new OA\Property(property: 'descrição', type: 'string', example: 'Gasosa de 350 ml'),
        new OA\Property(property: 'marca', type: 'string', nullable: true, example: 'Coca-Cola'),
        new OA\Property(property: 'codigo_produto', type: 'string', example: 'PROD-0001'),
        new OA\Property(property: 'codigo_barra', type: 'string', nullable: true, example: '5601234567890'),
        new OA\Property(property: 'preço_compra', type: 'number', format: 'float', example: 150.00),
        new OA\Property(property: 'preço_venda', type: 'number', format: 'float', example: 200.00),
        new OA\Property(property: 'id_categoria', type: 'integer', format: 'int64', example: 1),
        new OA\Property(property: 'IVA', type: 'number', format: 'float', example: 14.00),
        new OA\Property(property: 'id_unidade', type: 'integer', format: 'int64', example: 1),
        new OA\Property(property: 'id_stock', type: 'integer', format: 'int64', example: 1),
        new OA\Property(property: 'min_stock', type: 'number', format: 'float', example: 10.000),
        new OA\Property(property: 'estado', type: 'string', enum: ['activo', 'inactivo'], example: 'activo'),
    ]
)]
class ProdutosController extends Controller
{

    #[OA\Get(
        path: '/api/v1/produtos',
        summary: 'Listar produtos',
        description: 'Retorna todos os produtos cadastrados.',
        security: [['bearerAuth' => []]],
        tags: ['Produtos'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Lista de produtos retornada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista de produtos cadastrados'),
                    new OA\Property(property: 'produtos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Produto')),
                ])
            ),
            new OA\Response(
                response: 404,
                description: 'Não existem produtos cadastrados',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: false),
                    new OA\Property(property: 'message', type: 'string', example: 'Não foram encontrados cadastrados Produtos'),
                ])
            ),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    /**
     * Lista os produtos cadastrados.
     */
    public function index(): JsonResponse
    {
        $produtos = Produtos::all();
        if ($produtos->isEmpty()) {
            return response()->json([
                'status' => false,
                'message' => 'Não foram encontrados cadastrados Produtos'
            ], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'Lista de produtos cadastrados',
            'produtos' => $produtos
        ], 200);

    }

    #[OA\Post(
        path: '/api/v1/produtos',
        summary: 'Cadastrar produto',
        description: 'Cria um produto com os dados enviados.',
        security: [['bearerAuth' => []]],
        tags: ['Produtos'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ProdutoRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Produto cadastrado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Produto cadastrado com sucesso'),
                    new OA\Property(property: 'produto', ref: '#/components/schemas/Produto'),
                ])
            ),
            new OA\Response(response: 500, description: 'Erro ao cadastrar produto'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    /**
     * Valida e guarda um novo produto.
     */
    public function store(ProdutoRequest $produtoRequest): JsonResponse
    {
        DB::beginTransaction();
        try {
            $produto = Produtos::create($produtoRequest->validated());
            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Produto cadastrado com sucesso',
                'produto' => $produto
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return response()->json([
                'status' => false,
                'message' => 'Erro ao cadastrar produto',
            ], 500);
        }
    }

    #[OA\Get(
        path: '/api/v1/produtos/{produto}',
        summary: 'Consultar produto',
        description: 'Retorna os dados de um produto específico.',
        security: [['bearerAuth' => []]],
        tags: ['Produtos'],
        parameters: [
            new OA\Parameter(
                name: 'produto',
                in: 'path',
                description: 'ID do produto',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Produto encontrado',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Produto encontrado'),
                    new OA\Property(property: 'produto', ref: '#/components/schemas/Produto'),
                ])
            ),
            new OA\Response(response: 404, description: 'Produto não encontrado'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    /**
     * Exibe os dados do produto indicado.
     */
    public function show(Produtos $produto): JsonResponse
    {
        if (!$produto) {
            return response()->json([
                'status' => false,
                'message' => 'produto não encontrado',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Produto encontrado',
            'produto' => $produto,
        ], 200);
    }


    #[OA\Put(
        path: '/api/v1/produtos/{produto}',
        summary: 'Actualizar produto',
        description: 'Actualiza os dados do produto indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Produtos'],
        parameters: [
            new OA\Parameter(
                name: 'produto',
                in: 'path',
                description: 'ID do produto',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/ProdutoRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Produto actualizado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Produto Editado com sucesso'),
                    new OA\Property(property: 'produto', ref: '#/components/schemas/Produto'),
                ])
            ),
            new OA\Response(response: 404, description: 'Produto não encontrado'),
            new OA\Response(response: 422, description: 'Dados inválidos'),
            new OA\Response(response: 500, description: 'Erro ao actualizar o produto'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    /**
     * Actualiza o produto indicado com os dados validados.
     */
    public function update(ProdutoRequest $produtoRequest, Produtos $produto): JsonResponse
    {
        if (!$produto) {
            return response()->json([
                'status' => false,
                'message' => 'produto não encontrado',
            ], 404);
        }
        DB::beginTransaction();
        try {
            $produto->update($produtoRequest->validated());
            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Produto Editado com sucesso',
                'produto' => $produto
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return response()->json([
            'status' => false,
            'message' => 'Erro ao actualizar o produto',
        ], 500);
        }
         

    }

    #[OA\Delete(
        path: '/api/v1/produtos/{produto}',
        summary: 'Eliminar produto',
        description: 'Elimina o produto indicado.',
        security: [['bearerAuth' => []]],
        tags: ['Produtos'],
        parameters: [
            new OA\Parameter(
                name: 'produto',
                in: 'path',
                description: 'ID do produto',
                required: true,
                schema: new OA\Schema(type: 'integer', format: 'int64')
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Produto eliminado com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Produto eliminado com sucesso'),
                ])
            ),
            new OA\Response(response: 404, description: 'Produto não encontrado'),
            new OA\Response(response: 500, description: 'Erro ao eliminar produto'),
            new OA\Response(response: 401, description: 'Não autenticado'),
        ]
    )]
    /**
     * Elimina o produto indicado.
     */
    public function destroy(Produtos $produto): JsonResponse
    {
        if (!$produto) {
            return response()->json([
                'status' => false,
                'message' => 'produto não encontrado',
            ], 404);
        }
        DB::beginTransaction();
        try {
            $produto->delete();
            DB::commit();

            return response()->json([
                'status' => true,
                'message' => 'Produto eliminado com sucesso'
            ], 200);
        } catch (\Throwable $th) {
            DB::rollBack();
            report($th);

            return response()->json([
                'status' => false,
                'message' => 'erro ao eliminar produto'
            ], 500);
        }
    }
}
