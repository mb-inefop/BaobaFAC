<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Categoria',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'nome', type: 'string', example: 'Eletrónica'),
        new OA\Property(property: 'descricao', type: 'string', example: 'Categoria de produtos eletrónicos'),
        new OA\Property(property: 'estado', type: 'string', example: 'Activo', enum: ['Activo','Inactivo'])
    ]
)]
#[OA\Schema(
    schema: 'CategoriaRequest',
    type: 'object',
    required: ['nome'],
    properties: [
        new OA\Property(property: 'nome', type: 'string', example: 'Eletrónica'),
        new OA\Property(property: 'descricao', type: 'string', example: 'Categoria de produtos eletrónicos', nullable: true),
        new OA\Property(property: 'estado', type: 'string', example: 'Activo', enum: ['Activo','Inactivo'], nullable: true)
    ]
)]
class CategoriaController extends Controller
{
#[OA\Get(
        path: '/api/v1/categorias',
        summary: 'Listar todas as categorias',
        description: 'Retorna todas as categorias, do mais recente para o mais antigo.',
        security: [['bearerAuth' => []]],
        tags: ['Categorias'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categorias retornadas com sucesso, incluindo lista vazia',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Lista com todas as categorias'),
                    new OA\Property(property: 'categorias', type: 'array', items: new OA\Items(ref: '#/components/schemas/Categoria')),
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
            new OA\Response(
                response: 404,
                description: 'Nenhuma categoria encontrada',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: false),
                    new OA\Property(property: 'message', type: 'string', example: 'Nenhuma categoria encontrada'),
                ])
            ),
        ]
    )]
    public function index() :JsonResponse
    {
        $categorias = Categoria::all();
        if($categorias->isEmpty()){
            return response()->json([
                'status' => false,
                'message' => 'Nenhuma categoria encontrada'
            ], 404);
        }
        return response()->json([
            'status' => true,
            'categorias' => $categorias
        ], 200);
    }
#[OA\Post(
        path: '/api/v1/categorias',
        summary: 'Criar uma nova categoria',
        description: 'Cria uma nova categoria com os dados fornecidos.',
        security: [['bearerAuth' => []]],
        tags: ['Categorias'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/Categoria')
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'Categoria criada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Categoria criada com sucesso'),
                    new OA\Property(property: 'categoria', ref: '#/components/schemas/Categoria'),
                ])
            ),
            new OA\Response(
                response: 422,
                description: 'Dados de entrada inválidos',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: false),
                    new OA\Property(property: 'message', type: 'string', example: 'Dados de entrada inválidos'),
                ])
            ),
        ]
    )]
    /**
     * Store a newly created resource in storage.
     */
    public function store(CategoriaRequest $categoriaRequest) :JsonResponse
    {
        DB::beginTransaction();
        try {
            $categoria = Categoria::create($categoriaRequest->validated());
       DB::commit(); 
           return response()->json([
            'status' => true,
            'message' => 'Categoria criada com sucesso',
            'categoria' => $categoria
        ], 201);
         
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao criar categoria',
                'error' => $e->getMessage()
            ], 400);
        }
      
    
        
    }

#[OA\Get(
        path: '/api/v1/categorias/{categoria}',
        summary: 'Exibir uma categoria específica',
        description: 'Retorna os detalhes de uma categoria específica.',
        security: [['bearerAuth' => []]],
        tags: ['Categorias'],
        parameters: [
            new OA\Parameter(
                name: 'categoria',
                in: 'path',
                description: 'ID da categoria',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categoria encontrada',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Categoria encontrada'),
                    new OA\Property(property: 'categoria', ref: '#/components/schemas/Categoria'),
                ])
            ),
            new OA\Response(
                response: 404,
                description: 'Categoria não encontrada',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: false),
                    new OA\Property(property: 'message', type: 'string', example: 'Categoria não encontrada'),
                ])
            ),
        ]
    )]
    /**
     * Display the specified resource.
     */
    public function show(Categoria $categoria) :JsonResponse
    {
        if(!$categoria){
            return response()->json([
                'status' => false,
                'message' => 'Categoria não encontrada'
            ], 404);
        }
        return response()->json([
            'status' => true,
            'message' => 'categoria encontrada',
            'categoria' => $categoria
        ], 200);
    }
#[OA\Put(
        path: '/api/v1/categorias/{categoria}',
        summary: 'Actualizar uma categoria',
        description: 'Atualiza os dados de uma categoria específica.',
        security: [['bearerAuth' => []]],
        tags: ['Categorias'],
        parameters: [
            new OA\Parameter(
                name: 'categoria',
                in: 'path',
                description: 'ID da categoria',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(ref: '#/components/schemas/CategoriaRequest')
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categoria actualizada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Categoria actualizada com sucesso'),
                    new OA\Property(property: 'categoria', ref: '#/components/schemas/Categoria'),
                ])
            ),
            new OA\Response(
                response: 400,
                description: 'Dados inválidos',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: false),
                    new OA\Property(property: 'message', type: 'string', example: 'Dados inválidos'),
                ])
            ),
        ]
    )]

    /**
     * Update the specified resource in storage.
     */
    public function update(CategoriaRequest $request, Categoria $categoria) :JsonResponse
    {
        DB::beginTransaction();
        try {
            $categoria->update($request->validated());
            DB::commit();
            return response()->json([
                'status' => true,
                'message' => 'Categoria actualizada com sucesso',
                'categoria' => $categoria
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Erro ao actualizar categoria',
                'error' => $e->getMessage()
            ], 400);
        }
        
    }
#[OA\Delete(
        path: '/api/v1/categorias/{categoria}',
        summary: 'Eliminar uma categoria',
        description: 'Elimina uma categoria específica.',
        security: [['bearerAuth' => []]],
        tags: ['Categorias'],
        parameters: [
            new OA\Parameter(
                name: 'categoria',
                in: 'path',
                description: 'ID da categoria',
                required: true,
                schema: new OA\Schema(type: 'integer')
            )
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Categoria eliminada com sucesso',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: true),
                    new OA\Property(property: 'message', type: 'string', example: 'Categoria eliminada com sucesso'),
                ])
            ),
            new OA\Response(
                response: 404,
                description: 'Categoria não encontrada',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'status', type: 'boolean', example: false),
                    new OA\Property(property: 'message', type: 'string', example: 'Categoria não encontrada'),
                ])
            ),
        ]
    )]
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Categoria $categoria) :JsonResponse
    {
        if(!$categoria){
            return response()->json([
                'status' => false,
                'message'=> 'Categoria não encontrada'
            ], 404);
        }
        try {
            $categoria->delete();
            return response()->json([
                'status' => true,
                'message' => 'Categoria eliminada com sucesso'
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => false,
                'message' => 'Erro ao eliminar categoria',  
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
