<?php

namespace App\Repositories;

use App\Models\Cliente;
use App\Models\Factura;
use App\Models\Pagamento;
use App\Models\Produtos;
use App\Models\Stock;
use App\Models\stockMoviment;
use App\Models\VendaItem;
use App\Models\vendas;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class RelatoriosRepository
{
    public function salesQuery(array $filters): Builder
    {
        $query = vendas::query();

        $this->applyBaseFilters($query, $filters);

        if (! empty($filters['cliente_id'])) {
            $query->where('cliente_id', (int) $filters['cliente_id']);
        }

        if (! empty($filters['operador_id'])) {
            $query->where('user_id', (int) $filters['operador_id']);
        }

        return $this->applyDateWindow($query, $filters, 'updated_at');
    }

    public function paymentsQuery(array $filters): Builder
    {
        $query = Pagamento::query();

        if (! empty($filters['metodo_pagamento_id'])) {
            $query->where('metodo_pagamento_id', (int) $filters['metodo_pagamento_id']);
        }

        if (! empty($filters['cliente_id'])) {
            $query->whereHas('venda', function (Builder $saleQuery) use ($filters) {
                $saleQuery->where('cliente_id', (int) $filters['cliente_id']);
            });
        }

        if (! empty($filters['venda_id'])) {
            $query->where('venda_id', (int) $filters['venda_id']);
        }

        return $this->applyDateWindow($query, $filters, 'confirmado_em');
    }

    public function productsQuery(array $filters): Builder
    {
        $query = Produtos::query();

        if (! empty($filters['produto_id'])) {
            $query->whereKey((int) $filters['produto_id']);
        }

        return $query;
    }

    public function stockQuery(array $filters): Builder
    {
        $query = Stock::query()->with('produtos');

        if (! empty($filters['produto_id'])) {
            $query->where('produto_id', (int) $filters['produto_id']);
        }

        return $query;
    }

    public function customerQuery(array $filters): Builder
    {
        $query = Cliente::query();

        return $query;
    }

    public function invoiceQuery(array $filters): Builder
    {
        $query = Factura::query();

        if (! empty($filters['cliente_id'])) {
            $query->where('cliente_id', (int) $filters['cliente_id']);
        }

        return $this->applyDateWindow($query, $filters, 'data_emissao');
    }

    public function salesByStatus(array $filters): array
    {
        $query = $this->salesQuery($filters);
        $rows = $query->selectRaw('estado, count(*) as quantidade, COALESCE(sum(total), 0) as valor_total')
            ->groupBy('estado')
            ->get()
            ->keyBy('estado')
            ->toArray();

        $result = [];
        foreach (['concluida', 'pendente', 'cancelada'] as $status) {
            $result[$status] = [
                'quantidade' => (int) ($rows[$status]['quantidade'] ?? 0),
                'valor_total' => (float) ($rows[$status]['valor_total'] ?? 0),
            ];
        }

        return $result;
    }

    public function salesTrend(array $filters): array
    {
        return $this->salesQuery($filters)
            ->selectRaw('DATE(updated_at) as data, count(*) as quantidade, COALESCE(sum(total), 0) as valor_total')
            ->groupBy(DB::raw('DATE(updated_at)'))
            ->orderBy('data', 'asc')
            ->get()
            ->map(fn ($row) => [
                'data' => $row->data,
                'quantidade' => (int) $row->quantidade,
                'valor_total' => (float) $row->valor_total,
            ])
            ->all();
    }

    public function salesByPaymentMethod(array $filters): array
    {
        $query = Pagamento::query();

        if (! empty($filters['cliente_id'])) {
            $query->whereHas('venda', function (Builder $saleQuery) use ($filters) {
                $saleQuery->where('cliente_id', (int) $filters['cliente_id']);
            });
        }

        if (! empty($filters['metodo_pagamento_id'])) {
            $query->where('metodo_pagamento_id', (int) $filters['metodo_pagamento_id']);
        }

        $query = $this->applyDateWindow($query, $filters, 'confirmado_em');

        return $query
            ->selectRaw('metodo_pagamento_id, count(*) as quantidade, COALESCE(sum(valor), 0) as valor_total')
            ->groupBy('metodo_pagamento_id')
            ->with('metodoPagamento')
            ->get()
            ->map(fn ($row) => [
                'metodo_pagamento_id' => $row->metodo_pagamento_id,
                'nome' => optional($row->metodoPagamento)->nome ?? 'Não informado',
                'quantidade' => (int) $row->quantidade,
                'valor_total' => (float) $row->valor_total,
            ])
            ->all();
    }

    public function mostSoldProducts(array $filters): array
    {
        $query = VendaItem::query()
            ->join('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
            ->where('vendas.estado', 'concluida');

        if (! empty($filters['cliente_id'])) {
            $query->where('vendas.cliente_id', (int) $filters['cliente_id']);
        }

        if (! empty($filters['produto_id'])) {
            $query->where('venda_itens.produto_id', (int) $filters['produto_id']);
        }

        $query = $this->applyDateWindow($query, $filters, 'vendas.updated_at');

        return $query
            ->selectRaw('venda_itens.produto_id, sum(venda_itens.quantidade) as quantidade, sum(venda_itens.total) as valor_total')
            ->groupBy('venda_itens.produto_id')
            ->orderByDesc('quantidade')
            ->get()
            ->map(fn ($row) => [
                'produto_id' => (int) $row->produto_id,
                'quantidade' => (int) $row->quantidade,
                'valor_total' => (float) $row->valor_total,
                'nome' => optional(Produtos::find($row->produto_id))->nome ?? 'Produto não encontrado',
            ])
            ->all();
    }

    public function topCustomers(array $filters): array
    {
        $query = vendas::query()->where('estado', 'concluida');

        if (! empty($filters['cliente_id'])) {
            $query->where('cliente_id', (int) $filters['cliente_id']);
        }

        $query = $this->applyDateWindow($query, $filters, 'updated_at');

        return $query
            ->selectRaw('cliente_id, count(*) as quantidade_vendas, COALESCE(sum(total), 0) as valor_total, max(updated_at) as ultima_compra')
            ->groupBy('cliente_id')
            ->orderByDesc('valor_total')
            ->get()
            ->map(fn ($row) => [
                'cliente_id' => $row->cliente_id,
                'nome' => optional(Cliente::find($row->cliente_id))->nome ?? 'Cliente não informado',
                'quantidade_vendas' => (int) $row->quantidade_vendas,
                'valor_total' => (float) $row->valor_total,
                'ultima_compra' => $row->ultima_compra,
            ])
            ->all();
    }

    public function paymentsByStatus(array $filters): array
    {
        $query = $this->paymentsQuery($filters);
        $rows = $query->selectRaw('estado, count(*) as quantidade, COALESCE(sum(valor), 0) as valor_total, COALESCE(sum(valor_recebido), 0) as valor_recebido, COALESCE(sum(troco), 0) as troco_total')
            ->groupBy('estado')
            ->get()
            ->keyBy('estado')
            ->toArray();

        $states = ['confirmado', 'pendente', 'cancelado'];
        $result = [];
        foreach ($states as $state) {
            $result[$state] = [
                'quantidade' => (int) ($rows[$state]['quantidade'] ?? 0),
                'valor_total' => (float) ($rows[$state]['valor_total'] ?? 0),
                'valor_recebido' => (float) ($rows[$state]['valor_recebido'] ?? 0),
                'troco_total' => (float) ($rows[$state]['troco_total'] ?? 0),
            ];
        }

        return $result;
    }

    public function paymentMethodBreakdown(array $filters): array
    {
        return $this->paymentsQuery($filters)
            ->selectRaw('metodo_pagamento_id, count(*) as quantidade, COALESCE(sum(valor), 0) as valor_aplicado, COALESCE(sum(valor_recebido), 0) as valor_recebido, COALESCE(sum(troco), 0) as troco_total')
            ->groupBy('metodo_pagamento_id')
            ->with('metodoPagamento')
            ->get()
            ->map(fn ($row) => [
                'metodo_pagamento_id' => $row->metodo_pagamento_id,
                'nome' => optional($row->metodoPagamento)->nome ?? 'Método não informado',
                'quantidade' => (int) $row->quantidade,
                'valor_aplicado' => (float) $row->valor_aplicado,
                'valor_recebido' => (float) $row->valor_recebido,
                'troco_total' => (float) $row->troco_total,
            ])
            ->all();
    }

    public function lowStockProducts(): array
    {
        $query = Stock::query()->with('produtos')->whereColumn('quantidade', '<=', 'quantidade_minima');

        return $query->get()->map(fn ($stock) => [
            'produto_id' => $stock->produto_id,
            'nome' => optional($stock->produtos)->nome ?? 'Produto não encontrado',
            'quantidade' => (int) $stock->quantidade,
            'quantidade_minima' => (int) $stock->quantidade_minima,
        ])->all();
    }

    public function outOfStockProducts(): array
    {
        return Stock::query()->with('produtos')->where('quantidade', '<=', 0)->get()->map(fn ($stock) => [
            'produto_id' => $stock->produto_id,
            'nome' => optional($stock->produtos)->nome ?? 'Produto não encontrado',
            'quantidade' => (int) $stock->quantidade,
        ])->all();
    }

    public function stockMovementSummary(array $filters): array
    {
        $query = stockMoviment::query();
        $query = $this->applyDateWindow($query, $filters, 'created_at');

        $rows = $query->selectRaw('tipo, count(*) as quantidade_movimentos, COALESCE(sum(quantidade),0) as total_quantidade')
            ->groupBy('tipo')
            ->get();

        $summary = [
            'entradas' => 0,
            'saidas' => 0,
            'ajustes' => 0,
        ];

        foreach ($rows as $row) {
            $summary[$row->tipo] = (int) $row->total_quantidade;
        }

        return $summary;
    }

    public function historicalStockMovements(array $filters): array
    {
        $query = stockMoviment::query()->with('stock.produtos');
        $query = $this->applyDateWindow($query, $filters, 'created_at');

        return $query->orderByDesc('created_at')->get()->map(fn ($movement) => [
            'id' => $movement->id,
            'produto' => optional($movement->stock?->produtos)->nome ?? 'Produto não encontrado',
            'tipo' => $movement->tipo,
            'quantidade' => (int) $movement->quantidade,
            'saldo_anterior' => (int) $movement->saldo_anterior,
            'saldo_posterior' => (int) $movement->saldo_posterior,
            'motivo' => $movement->motivo,
            'data' => $movement->created_at?->toDateTimeString(),
        ])->all();
    }

    public function invoicesByStatus(array $filters): array
    {
        $query = $this->invoiceQuery($filters);
        $rows = $query->selectRaw('estado, count(*) as quantidade, COALESCE(sum(total),0) as valor_total, COALESCE(sum(total_iva),0) as total_iva')
            ->groupBy('estado')
            ->get()
            ->keyBy('estado')
            ->toArray();

        $result = [];
        foreach (['emitida', 'cancelada'] as $status) {
            $result[$status] = [
                'quantidade' => (int) ($rows[$status]['quantidade'] ?? 0),
                'valor_total' => (float) ($rows[$status]['valor_total'] ?? 0),
                'total_iva' => (float) ($rows[$status]['total_iva'] ?? 0),
            ];
        }

        return $result;
    }

    private function applyBaseFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }
    }

    private function applyDateWindow(Builder $query, array $filters, string $column): Builder
    {
        if (! empty($filters['data_inicio'])) {
            $query->where($column, '>=', $filters['data_inicio'].' 00:00:00');
        }

        if (! empty($filters['data_fim'])) {
            $query->where($column, '<=', $filters['data_fim'].' 23:59:59');
        }

        return $query;
    }
}
