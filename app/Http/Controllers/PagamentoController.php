<?php

namespace App\Http\Controllers;

use App\Http\Requests\PagamentoRequest;
use App\Services\PagamentoService;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Pagamento',
    type: 'object',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'venda_id', type: 'integer', example: 1),
        new OA\Property(property: 'metodo_pagamento_id', type: 'integer', example: 1),
        new OA\Property(property: 'codigo_pagamento', type: 'string', example: 'PAG-550E8400-E29B-41D4-A716-446655440000'),
        new OA\Property(property: 'valor', type: 'string', example: '100.00'),
        new OA\Property(property: 'valor_recebido', type: 'string', example: '120.00'),
        new OA\Property(property: 'troco', type: 'string', example: '10.00'),
        new OA\Property(property: 'referencia', type: 'string', nullable: true),
        new OA\Property(property: 'estado', type: 'string', enum: ['pendente', 'confirmado', 'cancelado']),
        new OA\Property(property: 'observacoes', type: 'string', nullable: true),
        new OA\Property(property: 'registrado_por', type: 'integer', example: 1),
        new OA\Property(property: 'confirmado_por', type: 'integer', nullable: true),
        new OA\Property(property: 'confirmado_em', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ]
)]
#[OA\Schema(
    schema: 'PagamentoRequest',
    type: 'object',
    required: ['metodo_pagamento_id', 'valor'],
    properties: [
        new OA\Property(property: 'metodo_pagamento_id', type: 'integer', example: 1),
        new OA\Property(property: 'valor', type: 'string', example: '100.00', description: 'Valor entregue pelo cliente, como string decimal com no máximo duas casas. Numerário pode exceder a dívida; o excedente é registado como troco. Outros métodos não podem exceder o saldo em dívida.'),
        new OA\Property(property: 'referencia', type: 'string', nullable: true, example: 'TRX-123'),
        new OA\Property(property: 'observacoes', type: 'string', nullable: true),
    ]
)]
class PagamentoController extends Controller
{
    public function __construct(private PagamentoService $pagamentoServices) {}

    #[OA\Post(path: '/api/v1/vendas/{venda}/pagamentos', summary: 'Registar pagamento', description: 'Regista pagamentos numa venda pendente com stock reservado. Dinheiro é confirmado imediatamente; outros métodos ficam pendentes. A venda só é concluída e facturada quando o total estiver integralmente confirmado.', security: [['bearerAuth' => []]], tags: ['Pagamentos'], parameters: [new OA\Parameter(name: 'venda', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/PagamentoRequest')), responses: [new OA\Response(response: 201, description: 'Pagamento registado'), new OA\Response(response: 404, description: 'Venda não encontrada'), new OA\Response(response: 422, description: 'Pagamento não permitido ou dados inválidos'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function store(PagamentoRequest $request, int $venda): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Pagamento registado com sucesso.',
            'pagamento' => $this->pagamentoServices->create($venda, $request->validated()),
        ], 201);
    }

    #[OA\Get(path: '/api/v1/pagamentos', summary: 'Listar pagamentos', security: [['bearerAuth' => []]], tags: ['Pagamentos'], responses: [new OA\Response(response: 200, description: 'Lista de pagamentos', content: new OA\JsonContent(properties: [new OA\Property(property: 'status', type: 'boolean', example: true), new OA\Property(property: 'pagamentos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Pagamento'))])), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function index(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Lista de pagamentos',
            'pagamentos' => $this->pagamentoServices->getAll(),
        ]);
    }

    #[OA\Get(path: '/api/v1/pagamentos/{pagamento}', summary: 'Consultar pagamento', security: [['bearerAuth' => []]], tags: ['Pagamentos'], parameters: [new OA\Parameter(name: 'pagamento', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Pagamento encontrado'), new OA\Response(response: 404, description: 'Pagamento não encontrado'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function show(int $pagamento): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Dados do pagamento',
            'pagamento' => $this->pagamentoServices->findOne($pagamento),
        ]);
    }

    #[OA\Post(path: '/api/v1/pagamentos/{pagamento}/confirmar', summary: 'Confirmar pagamento', description: 'Confirma um pagamento pendente pelo ID do registo. O pagamento parcial mantém a venda pendente; ao confirmar integralmente o saldo, a venda é concluída, o stock reservado é convertido em saída e a factura é emitida na mesma transacção.', security: [['bearerAuth' => []]], tags: ['Pagamentos'], parameters: [new OA\Parameter(name: 'pagamento', in: 'path', required: true, description: 'ID do registo de pagamento devolvido ao registar o pagamento.', schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Pagamento confirmado; a venda pode permanecer pendente se o saldo não estiver integralmente pago'), new OA\Response(response: 404, description: 'Pagamento não encontrado'), new OA\Response(response: 422, description: 'Pagamento não pendente, venda não pendente ou saldo insuficiente'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function confirm(int $pagamento): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Pagamento confirmado com sucesso.',
            'pagamento' => $this->pagamentoServices->confirm($pagamento),
        ]);
    }

    #[OA\Post(path: '/api/v1/pagamentos/{pagamento}/cancelar', summary: 'Cancelar pagamento pendente', description: 'Só pagamentos pendentes podem ser cancelados.', security: [['bearerAuth' => []]], tags: ['Pagamentos'], parameters: [new OA\Parameter(name: 'pagamento', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Pagamento cancelado'), new OA\Response(response: 404, description: 'Pagamento não encontrado'), new OA\Response(response: 422, description: 'Pagamento não pendente'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function cancel(int $pagamento): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Pagamento cancelado com sucesso.',
            'pagamento' => $this->pagamentoServices->cancel($pagamento),
        ]);
    }

    #[OA\Get(path: '/api/v1/vendas/{venda}/pagamentos', summary: 'Consultar pagamentos de uma venda', security: [['bearerAuth' => []]], tags: ['Pagamentos'], parameters: [new OA\Parameter(name: 'venda', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Pagamentos da venda'), new OA\Response(response: 404, description: 'Venda não encontrada'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function forSale(int $venda): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => 'Pagamentos da venda',
            'pagamentos' => $this->pagamentoServices->forSale($venda),
        ]);
    }

    #[OA\Get(path: '/api/v1/vendas/{venda}/situacao-financeira', summary: 'Consultar situação financeira de uma venda', security: [['bearerAuth' => []]], tags: ['Pagamentos'], parameters: [new OA\Parameter(name: 'venda', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Situação financeira calculada com pagamentos confirmados'), new OA\Response(response: 404, description: 'Venda não encontrada'), new OA\Response(response: 401, description: 'Não autenticado')])]
    public function financialSituation(int $venda): JsonResponse
    {
        return response()->json([
            'status' => true,
            'situacao_financeira' => $this->pagamentoServices->financialSituation($venda),
        ]);
    }
}
