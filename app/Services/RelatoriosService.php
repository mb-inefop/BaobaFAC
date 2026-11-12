<?php

namespace App\Services;

use App\Repositories\RelatoriosRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Response;

class RelatoriosService
{
    public function __construct(
        private RelatoriosRepository $relatoriosRepository
    ) {}

    public function dashboard(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $sales = $this->vendas($filters);
        $payments = $this->pagamentos($filters);
        $products = $this->produtos($filters);
        $stock = $this->stock($filters);
        $customers = $this->clientes($filters);
        $invoices = $this->facturas($filters);

        return [
            'relatorio' => 'dashboard',
            'periodo' => $this->periodo($filters),
            'indicadores' => [
                'quantidade_vendas_concluidas' => $sales['indicadores']['quantidade_vendas_concluidas'] ?? 0,
                'valor_total_vendas_concluidas' => $sales['indicadores']['valor_total_vendas_concluidas'] ?? 0,
                'ticket_medio' => $sales['indicadores']['ticket_medio'] ?? 0,
                'valor_total_pagamentos_confirmados' => $payments['indicadores']['valor_total_confirmado'] ?? 0,
                'valor_ainda_por_receber' => $payments['indicadores']['valor_por_receber'] ?? 0,
                'quantidade_facturas_emitidas' => $invoices['indicadores']['quantidade_emitidas'] ?? 0,
                'produtos_com_stock_baixo' => $stock['indicadores']['produtos_com_stock_baixo'] ?? 0,
                'produtos_esgotados' => $stock['indicadores']['produtos_esgotados'] ?? 0,
                'total_clientes_registados' => $customers['indicadores']['total_clientes'] ?? 0,
            ],
            'graficos' => [
                'evolucao_vendas_por_dia' => $sales['detalhes']['vendas_por_dia'] ?? [],
                'vendas_por_metodo_pagamento' => $payments['detalhes']['vendas_por_metodo_pagamento'] ?? [],
                'produtos_mais_vendidos' => $products['detalhes']['mais_vendidos'] ?? [],
            ],
        ];
    }

    public function vendas(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $status = $this->relatoriosRepository->salesByStatus($filters);
        $totaisConcluidas = $status['concluida']['quantidade'] ?? 0;
        $valorTotal = $status['concluida']['valor_total'] ?? 0.0;
        $ticketMedio = $totaisConcluidas > 0 ? round($valorTotal / $totaisConcluidas, 2) : 0.0;

        return [
            'relatorio' => 'vendas',
            'periodo' => $this->periodo($filters),
            'indicadores' => [
                'quantidade_vendas_concluidas' => $totaisConcluidas,
                'quantidade_vendas_pendentes' => $status['pendente']['quantidade'] ?? 0,
                'quantidade_vendas_canceladas' => $status['cancelada']['quantidade'] ?? 0,
                'valor_total_vendido' => round($valorTotal, 2),
                'ticket_medio' => $ticketMedio,
            ],
            'detalhes' => [
                'vendas_por_dia' => $this->relatoriosRepository->salesTrend($filters),
                'vendas_por_operador' => [],
                'vendas_por_cliente' => $this->relatoriosRepository->topCustomers($filters),
                'produtos_mais_vendidos' => $this->relatoriosRepository->mostSoldProducts($filters),
            ],
        ];
    }

    public function pagamentos(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $status = $this->relatoriosRepository->paymentsByStatus($filters);
        $confirmado = $status['confirmado'] ?? ['quantidade' => 0, 'valor_total' => 0, 'valor_recebido' => 0, 'troco_total' => 0];
        $pendente = $status['pendente'] ?? ['quantidade' => 0, 'valor_total' => 0];
        $cancelado = $status['cancelado'] ?? ['quantidade' => 0, 'valor_total' => 0];

        $valorRecebido = (float) ($confirmado['valor_recebido'] ?? 0);
        $valorAplicado = (float) ($confirmado['valor_total'] ?? 0);
        $valorTroco = (float) ($confirmado['troco_total'] ?? 0);

        $valorPorReceber = 0.0;
        $salesTotal = $this->relatoriosRepository->salesByStatus($filters)['concluida']['valor_total'] ?? 0;
        if ($salesTotal > 0) {
            $valorPorReceber = max(0.0, round($salesTotal - $valorAplicado, 2));
        }

        return [
            'relatorio' => 'pagamentos',
            'periodo' => $this->periodo($filters),
            'indicadores' => [
                'quantidade_pagamentos_confirmados' => (int) ($confirmado['quantidade'] ?? 0),
                'quantidade_pagamentos_pendentes' => (int) ($pendente['quantidade'] ?? 0),
                'quantidade_pagamentos_cancelados' => (int) ($cancelado['quantidade'] ?? 0),
                'valor_total_efectivamente_recebido' => round($valorRecebido, 2),
                'total_trocos_entregues' => round($valorTroco, 2),
                'valor_por_receber' => round($valorPorReceber, 2),
                'valor_total_confirmado' => round($valorAplicado, 2),
            ],
            'detalhes' => [
                'pagamentos_por_metodo' => $this->relatoriosRepository->paymentMethodBreakdown($filters),
            ],
        ];
    }

    public function produtos(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $query = $this->relatoriosRepository->productsQuery($filters);
        $total = $query->count();
        $activos = $query->where('estado', 'activo')->count();
        $inativos = $query->where('estado', 'inactivo')->count();

        $mostSold = $this->relatoriosRepository->mostSoldProducts($filters);
        $lessSold = array_reverse($mostSold);
        $commercialized = array_sum(array_map(fn ($row) => (int) ($row['quantidade'] ?? 0), $mostSold));

        $valorPorProduto = [];
        foreach ($mostSold as $row) {
            $valorPorProduto[] = [
                'produto_id' => $row['produto_id'],
                'nome' => $row['nome'],
                'valor_comercializado' => round((float) ($row['valor_total'] ?? 0), 2),
                'quantidade' => (int) ($row['quantidade'] ?? 0),
            ];
        }

        return [
            'relatorio' => 'produtos',
            'periodo' => $this->periodo($filters),
            'indicadores' => [
                'total_produtos_registados' => $total,
                'produtos_ativos' => $activos,
                'produtos_inativos' => $inativos,
                'quantidade_total_comercializada' => $commercialized,
            ],
            'detalhes' => [
                'mais_vendidos' => array_slice($mostSold, 0, 10),
                'menos_vendidos' => array_slice($lessSold, 0, 10),
                'valor_comercializado_por_produto' => $valorPorProduto,
            ],
        ];
    }

    public function stock(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $stockQuery = $this->relatoriosRepository->stockQuery($filters);
        $totalProdutosEmStock = $stockQuery->count();
        $baixo = $this->relatoriosRepository->lowStockProducts();
        $esgotados = $this->relatoriosRepository->outOfStockProducts();
        $movimentos = $this->relatoriosRepository->stockMovementSummary($filters);

        return [
            'relatorio' => 'stock',
            'periodo' => $this->periodo($filters),
            'indicadores' => [
                'quantidade_produtos_controlados_em_stock' => $totalProdutosEmStock,
                'produtos_com_stock_baixo' => count($baixo),
                'produtos_esgotados' => count($esgotados),
            ],
            'detalhes' => [
                'stock_actual_por_produto' => $stockQuery->get()->map(fn ($stock) => [
                    'produto_id' => $stock->produto_id,
                    'nome' => optional($stock->produtos)->nome ?? 'Produto não encontrado',
                    'quantidade' => (int) $stock->quantidade,
                    'quantidade_minima' => (int) $stock->quantidade_minima,
                ])->all(),
                'entradas_no_periodo' => $movimentos['entradas'] ?? 0,
                'saidas_no_periodo' => $movimentos['saidas'] ?? 0,
                'ajustes_no_periodo' => $movimentos['ajustes'] ?? 0,
                'historico_movimentos' => $this->relatoriosRepository->historicalStockMovements($filters),
            ],
        ];
    }

    public function clientes(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $clientesTotal = $this->relatoriosRepository->customerQuery($filters)->count();
        $vendas = $this->relatoriosRepository->salesQuery($filters)->where('estado', 'concluida');
        $clientesComCompras = $vendas->selectRaw('cliente_id')->distinct()->count('cliente_id');
        $clientesSemCompras = max(0, $clientesTotal - $clientesComCompras);

        $topClientes = $this->relatoriosRepository->topCustomers($filters);
        $recorrentes = array_values(array_filter($topClientes, fn ($cliente) => (int) ($cliente['quantidade_vendas'] ?? 0) >= 2));

        return [
            'relatorio' => 'clientes',
            'periodo' => $this->periodo($filters),
            'indicadores' => [
                'total_clientes_registados' => $clientesTotal,
                'clientes_que_efectuaram_compras_no_periodo' => $clientesComCompras,
                'clientes_sem_compras_no_periodo' => $clientesSemCompras,
                'clientes_recorrentes' => count($recorrentes),
                'total_clientes' => $clientesTotal,
            ],
            'detalhes' => [
                'principais_clientes_por_volume_de_compras' => $topClientes,
                'quantidade_de_compras_por_cliente' => $topClientes,
                'valor_total_comprado_por_cliente' => $topClientes,
                'data_ultima_compra' => $topClientes,
            ],
        ];
    }

    public function facturas(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $status = $this->relatoriosRepository->invoicesByStatus($filters);
        $valorTotal = (float) (($status['emitida']['valor_total'] ?? 0));
        $ivaTotal = (float) (($status['emitida']['total_iva'] ?? 0));

        return [
            'relatorio' => 'facturas',
            'periodo' => $this->periodo($filters),
            'indicadores' => [
                'quantidade_facturas_emitidas' => (int) ($status['emitida']['quantidade'] ?? 0),
                'quantidade_facturas_canceladas' => (int) ($status['cancelada']['quantidade'] ?? 0),
                'valor_total_facturado' => round($valorTotal, 2),
                'total_iva_facturado' => round($ivaTotal, 2),
                'quantidade_emitidas' => (int) ($status['emitida']['quantidade'] ?? 0),
            ],
            'detalhes' => [
                'facturas_por_cliente' => [],
                'facturas_por_periodo' => [],
            ],
        ];
    }

    public function exportPdf(string $tipo, array $filters = [], bool $download = false): Response
    {
        $payload = match ($tipo) {
            'dashboard' => $this->dashboard($filters),
            'vendas' => $this->vendas($filters),
            'pagamentos' => $this->pagamentos($filters),
            'produtos' => $this->produtos($filters),
            'stock' => $this->stock($filters),
            'clientes' => $this->clientes($filters),
            'facturas' => $this->facturas($filters),
            default => throw new \InvalidArgumentException('Relatório inválido.'),
        };

        $html = '<html><body><h1>'.ucfirst($tipo).'</h1><pre>'.htmlspecialchars(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)).'</pre></body></html>';
        $pdf = Pdf::loadHTML($html)->setPaper('a4');

        return $download
            ? $pdf->download(sprintf('%s-relatorio.pdf', $tipo))
            : $pdf->stream(sprintf('%s-relatorio.pdf', $tipo));
    }

    private function periodo(array $filters): array
    {
        return [
            'periodo' => $filters['periodo'] ?? 'mensal',
            'data_inicio' => $filters['data_inicio'] ?? null,
            'data_fim' => $filters['data_fim'] ?? null,
        ];
    }

    private function normalizeFilters(array $filters): array
    {
        $filters = $filters ?? [];

        if (! empty($filters['data_inicio']) && ! empty($filters['data_fim'])) {
            return $filters;
        }

        $periodo = $filters['periodo'] ?? 'mensal';
        $today = Carbon::today();

        switch ($periodo) {
            case 'diario':
                $filters['data_inicio'] = $today->format('Y-m-d');
                $filters['data_fim'] = $today->format('Y-m-d');
                break;
            case 'semanal':
                $filters['data_inicio'] = $today->copy()->subDays(6)->format('Y-m-d');
                $filters['data_fim'] = $today->format('Y-m-d');
                break;
            case 'mensal':
                $filters['data_inicio'] = $today->copy()->startOfMonth()->format('Y-m-d');
                $filters['data_fim'] = $today->format('Y-m-d');
                break;
            case 'anual':
                $filters['data_inicio'] = $today->copy()->startOfYear()->format('Y-m-d');
                $filters['data_fim'] = $today->format('Y-m-d');
                break;
            default:
                $filters['data_inicio'] = $filters['data_inicio'] ?? $today->copy()->startOfMonth()->format('Y-m-d');
                $filters['data_fim'] = $filters['data_fim'] ?? $today->format('Y-m-d');
                break;
        }

        return $filters;
    }
}
