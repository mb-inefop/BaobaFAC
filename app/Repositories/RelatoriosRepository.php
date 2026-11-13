<?php

namespace App\Repositories;

use App\Models\Cliente;
use App\Models\Empresa;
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
    public function company(): ?Empresa
    {
        return Empresa::query()->orderBy('id')->first();
    }

    public function salesQuery(array $filters): Builder
    {
        $query = vendas::query();

        if (! empty($filters['estado'])) {
            $query->where('vendas.estado', $filters['estado']);
        }
        if (! empty($filters['cliente_id'])) {
            $query->where('cliente_id', (int) $filters['cliente_id']);
        }
        if (! empty($filters['operador_id'])) {
            $query->where('user_id', (int) $filters['operador_id']);
        }
        if (! empty($filters['produto_id'])) {
            $query->whereHas('itens', fn (Builder $items) => $items->where('produto_id', (int) $filters['produto_id']));
        }

        return $this->applyDateWindow($query, $filters, 'vendas.updated_at');
    }

    public function paymentsQuery(array $filters): Builder
    {
        $query = Pagamento::query();

        if (! empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }
        if (! empty($filters['metodo_pagamento_id'])) {
            $query->where('metodo_pagamento_id', (int) $filters['metodo_pagamento_id']);
        }
        if (! empty($filters['cliente_id'])) {
            $query->whereHas('venda', fn (Builder $sale) => $sale->where('cliente_id', (int) $filters['cliente_id']));
        }
        if (! empty($filters['operador_id'])) {
            $query->whereHas('venda', fn (Builder $sale) => $sale->where('user_id', (int) $filters['operador_id']));
        }

        if (! empty($filters['data_inicio'])) {
            $query->whereRaw('COALESCE(confirmado_em, pagamentos.created_at) >= ?', [$filters['data_inicio'].' 00:00:00']);
        }
        if (! empty($filters['data_fim'])) {
            $query->whereRaw('COALESCE(confirmado_em, pagamentos.created_at) <= ?', [$filters['data_fim'].' 23:59:59']);
        }

        return $query;
    }

    public function productsQuery(array $filters): Builder
    {
        $query = Produtos::query();
        $this->applyProductFilters($query, $filters);

        return $query;
    }

    public function stockQuery(array $filters): Builder
    {
        $query = Stock::query()->with('produtos');

        if (! empty($filters['produto_id'])) {
            $query->where('produto_id', (int) $filters['produto_id']);
        }
        if (! empty($filters['categoria_id'])) {
            $query->whereHas('produtos', fn (Builder $product) => $product->where('id_categoria', (int) $filters['categoria_id']));
        }
        if (($filters['situacao_stock'] ?? null) === 'baixo') {
            $query->whereColumn('quantidade', '<=', 'quantidade_minima');
        } elseif (($filters['situacao_stock'] ?? null) === 'esgotado') {
            $query->where('quantidade', '<=', 0);
        } elseif (($filters['situacao_stock'] ?? null) === 'normal') {
            $query->whereColumn('quantidade', '>', 'quantidade_minima');
        }

        return $query;
    }

    public function customerQuery(array $filters): Builder
    {
        $query = Cliente::query();
        if (! empty($filters['cliente_id'])) {
            $query->whereKey((int) $filters['cliente_id']);
        }
        if (! empty($filters['tipo_cliente'])) {
            $query->where('tipo', $filters['tipo_cliente']);
        }

        return $query;
    }

    public function invoiceQuery(array $filters): Builder
    {
        $query = Factura::query();
        if (! empty($filters['cliente_id'])) {
            $query->where('cliente_id', (int) $filters['cliente_id']);
        }
        if (! empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }

        return $this->applyDateWindow($query, $filters, 'data_emissao');
    }

    public function salesByStatus(array $filters): array
    {
        $rows = $this->salesQuery($filters)
            ->selectRaw('estado, count(*) as quantidade, COALESCE(sum(total), 0) as valor_total')
            ->groupBy('estado')
            ->get()
            ->keyBy('estado');

        return $this->statusTotals($rows, ['concluida', 'pendente', 'cancelada']);
    }

    public function salesTrend(array $filters): array
    {
        return $this->salesQuery($filters)->where('estado', 'concluida')
            ->selectRaw('DATE(updated_at) as data, count(*) as quantidade, COALESCE(sum(total), 0) as valor_total')
            ->groupBy(DB::raw('DATE(updated_at)'))
            ->orderBy('data')
            ->get()
            ->map(fn ($row) => ['data' => $row->data, 'quantidade' => (int) $row->quantidade, 'valor_total' => (float) $row->valor_total])
            ->all();
    }

    public function outstandingSalesValue(array $filters): float
    {
        $salesFilters = array_intersect_key($filters, array_flip(['cliente_id', 'operador_id', 'data_inicio', 'data_fim']));

        return (float) $this->salesQuery($salesFilters)
            ->where('vendas.estado', 'concluida')
            ->withSum(['pagamentos as pagamentos_confirmados_sum' => fn (Builder $payments) => $payments->where('estado', 'confirmado')], 'valor')
            ->get()
            ->sum(fn (vendas $sale) => max(0, (float) $sale->total - (float) ($sale->pagamentos_confirmados_sum ?? 0)));
    }

    public function salesByOperator(array $filters): array
    {
        return $this->salesQuery($filters)->where('vendas.estado', 'concluida')
            ->leftJoin('users', 'users.id', '=', 'vendas.user_id')
            ->selectRaw("vendas.user_id as operador_id, COALESCE(users.name, 'Operador não identificado') as nome, count(vendas.id) as quantidade_vendas, COALESCE(sum(vendas.total), 0) as valor_total")
            ->groupBy('vendas.user_id', 'users.name')
            ->orderByDesc('valor_total')
            ->get()
            ->map(fn ($row) => ['operador_id' => $row->operador_id, 'nome' => $row->nome, 'quantidade_vendas' => (int) $row->quantidade_vendas, 'valor_total' => (float) $row->valor_total])
            ->all();
    }

    public function topCustomers(array $filters): array
    {
        $query = $this->salesQuery($filters)->where('vendas.estado', 'concluida')
            ->leftJoin('clientes', 'clientes.id', '=', 'vendas.cliente_id');
        if (! empty($filters['exclude_anonymous'])) {
            $query->whereNotNull('vendas.cliente_id');
        }
        if (! empty($filters['tipo_cliente'])) {
            $query->where('clientes.tipo', $filters['tipo_cliente']);
        }

        return $query
            ->selectRaw("vendas.cliente_id, COALESCE(clientes.nome, 'Consumidor final') as nome, count(vendas.id) as quantidade_vendas, COALESCE(sum(vendas.total), 0) as valor_total, max(vendas.updated_at) as ultima_compra")
            ->groupBy('vendas.cliente_id', 'clientes.nome')
            ->orderByDesc('valor_total')
            ->get()
            ->map(fn ($row) => [
                'cliente_id' => $row->cliente_id,
                'nome' => $row->nome,
                'quantidade_vendas' => (int) $row->quantidade_vendas,
                'valor_total' => (float) $row->valor_total,
                'ultima_compra' => $row->ultima_compra,
            ])
            ->all();
    }

    public function mostSoldProducts(array $filters): array
    {
        $query = VendaItem::query()
            ->join('vendas', 'vendas.id', '=', 'venda_itens.venda_id')
            ->join('produtos', 'produtos.id', '=', 'venda_itens.produto_id')
            ->where('vendas.estado', 'concluida');

        if (! empty($filters['cliente_id'])) {
            $query->where('vendas.cliente_id', (int) $filters['cliente_id']);
        }
        if (! empty($filters['operador_id'])) {
            $query->where('vendas.user_id', (int) $filters['operador_id']);
        }
        if (! empty($filters['produto_id'])) {
            $query->where('venda_itens.produto_id', (int) $filters['produto_id']);
        }
        if (! empty($filters['categoria_id'])) {
            $query->where('produtos.id_categoria', (int) $filters['categoria_id']);
        }
        if (! empty($filters['estado_produto'])) {
            $query->where('produtos.estado', $filters['estado_produto']);
        }
        $query = $this->applyDateWindow($query, $filters, 'vendas.updated_at');

        return $query
            ->selectRaw('venda_itens.produto_id, produtos.nome, sum(venda_itens.quantidade) as quantidade, sum(venda_itens.total) as valor_total')
            ->groupBy('venda_itens.produto_id', 'produtos.nome')
            ->orderByDesc('quantidade')
            ->get()
            ->map(fn ($row) => ['produto_id' => (int) $row->produto_id, 'nome' => $row->nome, 'quantidade' => (int) $row->quantidade, 'valor_total' => (float) $row->valor_total])
            ->all();
    }

    public function paymentsByStatus(array $filters): array
    {
        $rows = $this->paymentsQuery($filters)
            ->selectRaw('estado, count(*) as quantidade, COALESCE(sum(valor), 0) as valor_total, COALESCE(sum(valor_recebido), 0) as valor_recebido, COALESCE(sum(troco), 0) as troco_total')
            ->groupBy('estado')
            ->get()
            ->keyBy('estado');

        return $this->statusTotals($rows, ['confirmado', 'pendente', 'cancelado'], true);
    }

    public function paymentMethodBreakdown(array $filters): array
    {
        return $this->paymentsQuery($filters)
            ->selectRaw("metodo_pagamento_id, count(*) as quantidade, COALESCE(sum(CASE WHEN estado = 'confirmado' THEN valor ELSE 0 END), 0) as valor_aplicado, COALESCE(sum(CASE WHEN estado = 'confirmado' THEN valor_recebido ELSE 0 END), 0) as valor_recebido, COALESCE(sum(CASE WHEN estado = 'confirmado' THEN troco ELSE 0 END), 0) as troco_total, COALESCE(sum(CASE WHEN estado = 'pendente' THEN valor ELSE 0 END), 0) as valor_pendente, COALESCE(sum(CASE WHEN estado = 'cancelado' THEN valor ELSE 0 END), 0) as valor_cancelado")
            ->groupBy('metodo_pagamento_id')
            ->with('metodoPagamento')
            ->get()
            ->map(fn ($row) => [
                'metodo_pagamento_id' => $row->metodo_pagamento_id,
                'nome' => $row->metodoPagamento?->nome ?? 'Método não informado',
                'quantidade' => (int) $row->quantidade,
                'valor_aplicado' => (float) $row->valor_aplicado,
                'valor_recebido' => (float) $row->valor_recebido,
                'troco_total' => (float) $row->troco_total,
                'valor_pendente' => (float) $row->valor_pendente,
                'valor_cancelado' => (float) $row->valor_cancelado,
            ])
            ->all();
    }

    public function lowStockProducts(array $filters = []): array
    {
        return $this->stockQuery([...$filters, 'situacao_stock' => 'baixo'])->get()
            ->map(fn ($stock) => ['produto_id' => $stock->produto_id, 'nome' => $stock->produtos?->nome ?? 'Produto não encontrado', 'quantidade' => (int) $stock->quantidade, 'quantidade_minima' => (int) $stock->quantidade_minima])
            ->all();
    }

    public function outOfStockProducts(array $filters = []): array
    {
        return $this->stockQuery([...$filters, 'situacao_stock' => 'esgotado'])->get()
            ->map(fn ($stock) => ['produto_id' => $stock->produto_id, 'nome' => $stock->produtos?->nome ?? 'Produto não encontrado', 'quantidade' => (int) $stock->quantidade])
            ->all();
    }

    public function stockMovementSummary(array $filters): array
    {
        $rows = $this->stockMovementsQuery($filters)
            ->selectRaw('tipo, count(*) as quantidade_movimentos, COALESCE(sum(quantidade), 0) as total_quantidade')
            ->groupBy('tipo')
            ->get()
            ->keyBy('tipo');

        return [
            'entrada' => (int) ($rows['entrada']->total_quantidade ?? 0),
            'saida' => (int) ($rows['saida']->total_quantidade ?? 0),
            'ajuste' => (int) ($rows['ajuste']->total_quantidade ?? 0),
        ];
    }

    public function historicalStockMovements(array $filters): array
    {
        return $this->stockMovementsQuery($filters)->with('stock.produtos')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn ($movement) => [
                'id' => $movement->id,
                'produto' => $movement->stock?->produtos?->nome ?? 'Produto não encontrado',
                'tipo' => $movement->tipo,
                'quantidade' => (int) $movement->quantidade,
                'saldo_anterior' => (int) $movement->saldo_anterior,
                'saldo_posterior' => (int) $movement->saldo_posterior,
                'motivo' => $movement->motivo,
                'data' => $movement->created_at?->toDateTimeString(),
            ])
            ->all();
    }

    public function invoicesByStatus(array $filters): array
    {
        $rows = $this->invoiceQuery($filters)
            ->selectRaw('estado, count(*) as quantidade, COALESCE(sum(total), 0) as valor_total, COALESCE(sum(total_iva), 0) as total_iva')
            ->groupBy('estado')
            ->get()
            ->keyBy('estado');

        return $this->statusTotals($rows, ['emitida', 'cancelada'], true);
    }

    public function invoicesByCustomer(array $filters): array
    {
        return $this->invoiceQuery($filters)
            ->selectRaw("COALESCE(cliente_nome, 'Consumidor final') as nome, count(*) as quantidade, COALESCE(sum(total), 0) as valor_total, COALESCE(sum(total_iva), 0) as total_iva")
            ->groupBy('cliente_nome')
            ->orderByDesc('valor_total')
            ->get()
            ->map(fn ($row) => ['cliente' => $row->nome, 'quantidade' => (int) $row->quantidade, 'valor_total' => (float) $row->valor_total, 'total_iva' => (float) $row->total_iva])
            ->all();
    }

    public function invoicesByDate(array $filters): array
    {
        return $this->invoiceQuery($filters)
            ->selectRaw('DATE(data_emissao) as data, count(*) as quantidade, COALESCE(sum(total), 0) as valor_total, COALESCE(sum(total_iva), 0) as total_iva')
            ->groupBy(DB::raw('DATE(data_emissao)'))
            ->orderBy('data')
            ->get()
            ->map(fn ($row) => ['data' => $row->data, 'quantidade' => (int) $row->quantidade, 'valor_total' => (float) $row->valor_total, 'total_iva' => (float) $row->total_iva])
            ->all();
    }

    public function invoiceDetails(array $filters): array
    {
        return $this->invoiceQuery($filters)
            ->orderBy('data_emissao')
            ->get(['codigo_factura', 'data_emissao', 'cliente_nome', 'estado', 'total', 'total_iva'])
            ->map(fn (Factura $invoice) => [
                'codigo_factura' => $invoice->codigo_factura,
                'data_emissao' => $invoice->data_emissao?->format('d/m/Y H:i'),
                'cliente' => $invoice->cliente_nome ?? 'Consumidor final',
                'estado' => $invoice->estado,
                'valor_facturado' => (float) $invoice->total,
                'iva' => (float) $invoice->total_iva,
            ])
            ->all();
    }

    private function stockMovementsQuery(array $filters): Builder
    {
        $query = stockMoviment::query();
        if (! empty($filters['tipo_movimento'])) {
            $query->where('tipo', $filters['tipo_movimento']);
        }
        if (! empty($filters['produto_id'])) {
            $query->whereHas('stock', fn (Builder $stock) => $stock->where('produto_id', (int) $filters['produto_id']));
        }
        if (! empty($filters['categoria_id'])) {
            $query->whereHas('stock.produtos', fn (Builder $product) => $product->where('id_categoria', (int) $filters['categoria_id']));
        }

        return $this->applyDateWindow($query, $filters, 'created_at');
    }

    private function applyProductFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['produto_id'])) {
            $query->whereKey((int) $filters['produto_id']);
        }
        if (! empty($filters['categoria_id'])) {
            $query->where('id_categoria', (int) $filters['categoria_id']);
        }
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

    private function statusTotals(iterable $rows, array $states, bool $paymentFields = false): array
    {
        $result = [];
        foreach ($states as $state) {
            $row = $rows[$state] ?? null;
            $result[$state] = [
                'quantidade' => (int) ($row->quantidade ?? 0),
                'valor_total' => (float) ($row->valor_total ?? 0),
            ];
            if ($paymentFields) {
                $result[$state] += [
                    'valor_recebido' => (float) ($row->valor_recebido ?? 0),
                    'troco_total' => (float) ($row->troco_total ?? 0),
                    'total_iva' => (float) ($row->total_iva ?? 0),
                ];
            }
        }

        return $result;
    }
}
