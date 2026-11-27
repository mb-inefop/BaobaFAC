<?php

namespace App\Services;

use App\Repositories\RelatoriosRepository;
use Carbon\Carbon;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Spatie\Browsershot\Browsershot;

class RelatoriosService
{
    private const TITLES = [
        'dashboard' => 'Dashboard comercial',
        'vendas' => 'Relatório de vendas',
        'pagamentos' => 'Relatório de pagamentos',
        'produtos' => 'Relatório de produtos',
        'stock' => 'Relatório de stock',
        'clientes' => 'Relatório de clientes',
        'facturas' => 'Relatório de facturas',
    ];

    public function __construct(private RelatoriosRepository $relatoriosRepository) {}

    public function dashboard(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $sales = $this->relatoriosRepository->salesByStatus($filters);
        $payments = $this->relatoriosRepository->paymentsByStatus($filters);
        $invoices = $this->relatoriosRepository->invoicesByStatus($filters);
        $lowStock = $this->relatoriosRepository->lowStockProducts();
        $outOfStock = $this->relatoriosRepository->outOfStockProducts();
        $topProducts = array_slice($this->relatoriosRepository->mostSoldProducts($filters), 0, 10);
        $salesTotal = $sales['concluida']['valor_total'];

        return $this->documentData('dashboard', $filters, [
            'Vendas concluídas' => $sales['concluida']['quantidade'],
            'Valor vendido' => $salesTotal,
            'Ticket médio' => $sales['concluida']['quantidade'] > 0 ? round($salesTotal / $sales['concluida']['quantidade'], 2) : 0,
            'Valor recebido' => $payments['confirmado']['valor_recebido'],
            'Facturas emitidas' => $invoices['emitida']['quantidade'],
            'Produtos com stock baixo' => count($lowStock),
            'Produtos esgotados' => count($outOfStock),
        ], [
            'Evolução das vendas' => $this->relatoriosRepository->salesTrend($filters),
            'Produtos mais vendidos' => $topProducts,
        ]);
    }

    public function vendas(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $status = $this->relatoriosRepository->salesByStatus($filters);
        $concluidas = $status['concluida']['quantidade'];
        $valorVendido = $status['concluida']['valor_total'];

        return $this->documentData('vendas', $filters, [
            'Vendas concluídas' => $concluidas,
            'Vendas pendentes' => $status['pendente']['quantidade'],
            'Vendas canceladas' => $status['cancelada']['quantidade'],
            'Valor vendido' => round($valorVendido, 2),
            'Ticket médio' => $concluidas > 0 ? round($valorVendido / $concluidas, 2) : 0,
        ], [
            'Vendas por dia' => $this->relatoriosRepository->salesTrend($filters),
            'Vendas por operador' => $this->relatoriosRepository->salesByOperator($filters),
            'Vendas por cliente' => $this->relatoriosRepository->topCustomers($filters),
            'Produtos vendidos' => $this->relatoriosRepository->mostSoldProducts($filters),
        ]);
    }

    public function pagamentos(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $status = $this->relatoriosRepository->paymentsByStatus($filters);
        $confirmed = $status['confirmado'];

        return $this->documentData('pagamentos', $filters, [
            'Pagamentos confirmados' => $confirmed['quantidade'],
            'Pagamentos pendentes' => $status['pendente']['quantidade'],
            'Pagamentos cancelados' => $status['cancelado']['quantidade'],
            'Valor pendente' => round($status['pendente']['valor_total'], 2),
            'Valor cancelado' => round($status['cancelado']['valor_total'], 2),
            'Valor recebido' => round($confirmed['valor_recebido'], 2),
            'Valor aplicado a vendas' => round($confirmed['valor_total'], 2),
            'Troco entregue' => round($confirmed['troco_total'], 2),
            'Valor em dívida' => $this->relatoriosRepository->outstandingSalesValue($filters),
        ], [
            'Pagamentos por método' => $this->relatoriosRepository->paymentMethodBreakdown($filters),
        ]);
    }

    public function produtos(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $products = $this->relatoriosRepository->productsQuery($filters);
        $mostSold = $this->relatoriosRepository->mostSoldProducts([
            ...$filters,
            'estado_produto' => $filters['estado'] ?? null,
        ]);
        $lessSold = array_reverse($mostSold);

        return $this->documentData('produtos', $filters, [
            'Produtos registados' => $products->count(),
            'Produtos activos' => (clone $products)->where('estado', 'activo')->count(),
            'Produtos inactivos' => (clone $products)->where('estado', 'inactivo')->count(),
            'Unidades vendidas' => array_sum(array_column($mostSold, 'quantidade')),
            'Valor comercializado' => round(array_sum(array_column($mostSold, 'valor_total')), 2),
        ], [
            'Produtos mais vendidos' => array_slice($mostSold, 0, 10),
            'Produtos menos vendidos' => array_slice($lessSold, 0, 10),
        ]);
    }

    public function stock(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $stock = $this->relatoriosRepository->stockQuery($filters);
        $movementTotals = $this->relatoriosRepository->stockMovementSummary($filters);
        $lowStock = $this->relatoriosRepository->lowStockProducts($filters);
        $outOfStock = $this->relatoriosRepository->outOfStockProducts($filters);

        return $this->documentData('stock', $filters, [
            'Produtos controlados' => $stock->count(),
            'Unidades em saldo actual' => (int) (clone $stock)->sum('quantidade'),
            'Produtos com stock baixo' => count($lowStock),
            'Produtos esgotados' => count($outOfStock),
            'Unidades entradas no período' => $movementTotals['entrada'],
            'Unidades saídas no período' => $movementTotals['saida'],
            'Unidades ajustadas no período' => $movementTotals['ajuste'],
        ], [
            'Saldo actual por produto' => $stock->get()->map(fn ($row) => [
                'produto_id' => $row->produto_id,
                'produto' => $row->produtos?->nome ?? 'Produto não encontrado',
                'quantidade' => (int) $row->quantidade,
                'quantidade_minima' => (int) $row->quantidade_minima,
            ])->all(),
            'Movimentos no período' => $this->relatoriosRepository->historicalStockMovements($filters),
            'Produtos com stock baixo' => $lowStock,
        ]);
    }

    public function clientes(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $customerFilters = [...$filters, 'exclude_anonymous' => true];
        $topCustomers = $this->relatoriosRepository->topCustomers($customerFilters);
        $recurring = array_filter($topCustomers, fn (array $customer) => $customer['quantidade_vendas'] >= 2);

        return $this->documentData('clientes', $filters, [
            'Clientes registados' => $this->relatoriosRepository->customerQuery($filters)->count(),
            'Clientes com compras no período' => count($topCustomers),
            'Clientes recorrentes' => count($recurring),
            'Compras concluídas' => array_sum(array_column($topCustomers, 'quantidade_vendas')),
            'Valor comprado' => round(array_sum(array_column($topCustomers, 'valor_total')), 2),
        ], [
            'Actividade de clientes' => $topCustomers,
            'Clientes recorrentes' => array_values($recurring),
        ]);
    }

    public function facturas(array $filters = []): array
    {
        $filters = $this->normalizeFilters($filters);
        $status = $this->relatoriosRepository->invoicesByStatus($filters);
        $issued = $status['emitida'];

        return $this->documentData('facturas', $filters, [
            'Facturas emitidas' => $issued['quantidade'],
            'Facturas canceladas' => $status['cancelada']['quantidade'],
            'Valor facturado' => round($issued['valor_total'], 2),
            'IVA facturado' => round($issued['total_iva'], 2),
        ], [
            'Documentos de factura' => $this->relatoriosRepository->invoiceDetails($filters),
            'Facturas por cliente' => $this->relatoriosRepository->invoicesByCustomer($filters),
            'Facturas por data de emissão' => $this->relatoriosRepository->invoicesByDate($filters),
        ]);
    }

    public function exportPdf(string $tipo, array $filters = [], bool $download = false, ?string $userName = null): Response
    {
        $method = $tipo;
        if (! in_array($method, ['dashboard', 'vendas', 'pagamentos', 'produtos', 'stock', 'clientes', 'facturas'], true)) {
            throw new \InvalidArgumentException('Relatório inválido.');
        }

        $data = $this->{$method}($filters);
        $empresa = $this->relatoriosRepository->company();
        $charts = $this->charts($data);
        $chartJs = $charts === [] ? null : base64_encode($this->chartJs());
        $html = view('relatorios.pdf', [
            'relatorio' => $data,
            'empresa' => $empresa,
            'logoDataUri' => $this->logoDataUri($empresa?->logo),
            'utilizador' => $userName ?? 'Utilizador não identificado',
            'emitidoEm' => now(),
            'charts' => $charts,
            'chartsJson' => json_encode($charts, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
            'chartJs' => $chartJs,
        ])->render();
        $filename = $tipo.'-relatorio-'.$data['periodo']['data_inicio'].'-'.$data['periodo']['data_fim'].'.pdf';
        $browserShot = Browsershot::html($html)
            ->setNodeBinary(config('browsershot.node_binary'))
            ->setNodeModulePath(config('browsershot.node_module_path'))
            ->noSandbox()
            ->format('A4')
            ->margins(10, 10, 14, 10)
            ->showBackground()
            ->timeout((int) config('browsershot.timeout'));

        $chromePath = config('browsershot.chrome_path');
        if ($chromePath) {
            $browserShot->setChromePath($chromePath);
        }
        if ($charts !== []) {
            $browserShot->waitForFunction(
                '() => window.__reportChartsReady === true',
                timeout: (int) config('browsershot.charts_timeout')
            );
        }

        return response($browserShot->pdf(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($download ? 'attachment' : 'inline').'; filename="'.$filename.'"',
        ]);
    }

    private function documentData(string $type, array $filters, array $indicators, array $tables): array
    {
        $nonEmpty = array_filter($tables, fn (array $rows) => $rows !== []);
        $observations = [];
        if ($nonEmpty === [] && ! array_filter($indicators, fn ($value) => (float) $value !== 0.0)) {
            $observations[] = 'Não foram encontrados resultados para o período e filtros seleccionados.';
        } else {
            foreach ($indicators as $label => $value) {
                if ((float) $value !== 0.0) {
                    $observations[] = $label.': '.(is_numeric($value) ? number_format((float) $value, 2, ',', '.') : $value).'.';
                }
            }
            if ($observations === []) {
                $observations[] = 'Foram encontrados registos detalhados, sem valores agregados diferentes de zero.';
            }
        }

        return [
            'tipo' => $type,
            'titulo' => self::TITLES[$type],
            'periodo' => $this->periodo($filters),
            'indicadores' => $indicators,
            'tabelas' => $tables,
            'observacoes' => $observations,
        ];
    }

    private function periodo(array $filters): array
    {
        return [
            'periodo' => $filters['periodo'],
            'data_inicio' => $filters['data_inicio'],
            'data_fim' => $filters['data_fim'],
        ];
    }

    private function normalizeFilters(array $filters): array
    {
        $today = Carbon::today();
        $period = $filters['periodo'] ?? ((! empty($filters['data_inicio']) || ! empty($filters['data_fim'])) ? 'personalizado' : 'mensal');

        if ($period === 'personalizado') {
            $start = Carbon::parse($filters['data_inicio']);
            $end = Carbon::parse($filters['data_fim']);
        } else {
            $start = match ($period) {
                'diario' => $today->copy(),
                'semanal' => $today->copy()->subDays(6),
                'anual' => $today->copy()->startOfYear(),
                default => $today->copy()->startOfMonth(),
            };
            $end = $today;
            if (! empty($filters['data_inicio'])) {
                $start = Carbon::parse($filters['data_inicio']);
            }
            if (! empty($filters['data_fim'])) {
                $end = Carbon::parse($filters['data_fim']);
            }
        }

        return [
            ...$filters,
            'periodo' => $period,
            'data_inicio' => $start->toDateString(),
            'data_fim' => $end->toDateString(),
        ];
    }

    private function charts(array $report): array
    {
        $tables = $report['tabelas'];
        $chart = static function (string $title, string $type, array $rows, string $labelKey, array $datasets): ?array {
            if ($rows === []) {
                return null;
            }

            return [
                'title' => $title,
                'type' => $type,
                'labels' => array_map(fn (array $row) => (string) ($row[$labelKey] ?? ''), $rows),
                'datasets' => array_map(function (array $dataset) use ($rows): array {
                    $key = $dataset['key'];
                    unset($dataset['key']);

                    return [
                        ...$dataset,
                        'data' => array_map(fn (array $row) => (float) ($row[$key] ?? 0), $rows),
                    ];
                }, $datasets),
            ];
        };

        $charts = match ($report['tipo']) {
            'dashboard', 'vendas' => [
                $chart('Vendas ao longo do período', 'line', $tables['Vendas por dia'] ?? $tables['Evolução das vendas'] ?? [], 'data', [
                    ['label' => 'Valor vendido (Kz)', 'key' => 'valor_total', 'borderColor' => '#236b55', 'backgroundColor' => 'rgba(35, 107, 85, 0.15)', 'yAxisID' => 'y'],
                    ['label' => 'Quantidade de vendas', 'key' => 'quantidade', 'borderColor' => '#e09b39', 'backgroundColor' => 'rgba(224, 155, 57, 0.18)', 'yAxisID' => 'y1'],
                ]),
                $report['tipo'] === 'dashboard'
                    ? $chart('Produtos mais vendidos', 'bar', $tables['Produtos mais vendidos'] ?? [], 'nome', [
                        ['label' => 'Unidades', 'key' => 'quantidade', 'backgroundColor' => '#5d9b7c'],
                    ])
                    : null,
            ],
            'pagamentos' => [
                $chart('Pagamentos por método', 'bar', $tables['Pagamentos por método'] ?? [], 'nome', [
                    ['label' => 'Confirmado (Kz)', 'key' => 'valor_aplicado', 'backgroundColor' => '#236b55'],
                    ['label' => 'Pendente (Kz)', 'key' => 'valor_pendente', 'backgroundColor' => '#e09b39'],
                    ['label' => 'Cancelado (Kz)', 'key' => 'valor_cancelado', 'backgroundColor' => '#c45151'],
                ]),
            ],
            'produtos' => [
                $chart('Produtos mais vendidos', 'bar', $tables['Produtos mais vendidos'] ?? [], 'nome', [
                    ['label' => 'Unidades vendidas', 'key' => 'quantidade', 'backgroundColor' => '#5d9b7c'],
                    ['label' => 'Valor comercializado (Kz)', 'key' => 'valor_total', 'backgroundColor' => '#e09b39'],
                ]),
            ],
            'stock' => [$this->stockMovementsChart($tables['Movimentos no período'] ?? [])],
            'clientes' => [
                $chart('Compras por cliente', 'bar', array_slice($tables['Actividade de clientes'] ?? [], 0, 10), 'nome', [
                    ['label' => 'Compras (Kz)', 'key' => 'valor_total', 'backgroundColor' => '#5d9b7c'],
                ]),
            ],
            'facturas' => [
                $chart('Facturação por data de emissão', 'line', $tables['Facturas por data de emissão'] ?? [], 'data', [
                    ['label' => 'Facturado (Kz)', 'key' => 'valor_total', 'borderColor' => '#236b55', 'backgroundColor' => 'rgba(35, 107, 85, 0.15)'],
                    ['label' => 'IVA (Kz)', 'key' => 'total_iva', 'borderColor' => '#e09b39', 'backgroundColor' => 'rgba(224, 155, 57, 0.18)'],
                ]),
            ],
            default => [],
        };

        return array_values(array_filter($charts));
    }

    private function stockMovementsChart(array $movements): ?array
    {
        if ($movements === []) {
            return null;
        }

        $totals = ['entrada' => 0, 'saida' => 0, 'ajuste' => 0];
        foreach ($movements as $movement) {
            $type = $movement['tipo'];
            $totals[$type] = ($totals[$type] ?? 0) + $movement['quantidade'];
        }

        return [
            'title' => 'Movimentos de stock no período',
            'type' => 'bar',
            'labels' => ['Entrada', 'Saída', 'Ajuste'],
            'datasets' => [[
                'label' => 'Quantidade movimentada',
                'data' => [$totals['entrada'], $totals['saida'], $totals['ajuste']],
                'backgroundColor' => ['#5d9b7c', '#c45151', '#e09b39'],
            ]],
        ];
    }

    private function chartJs(): string
    {
        $path = base_path('node_modules/chart.js/dist/chart.umd.js');
        $library = is_file($path) ? file_get_contents($path) : false;
        if ($library === false) {
            throw new \RuntimeException('Chart.js não está instalado. Execute npm install antes de gerar relatórios com gráficos.');
        }

        return $library;
    }

    private function logoDataUri(?string $logo): ?string
    {
        if (! $logo) {
            return null;
        }

        $storage = Storage::disk('public');
        $storageRoot = realpath($storage->path(''));
        $storagePath = realpath($storage->path($logo));
        if ($storageRoot && $storagePath && str_starts_with($storagePath, $storageRoot.DIRECTORY_SEPARATOR) && is_file($storagePath)) {
            $path = $storagePath;
        } else {
            $publicRoot = realpath(public_path());
            $publicPath = realpath(public_path($logo));
            if (! $publicRoot || ! $publicPath || ! str_starts_with($publicPath, $publicRoot.DIRECTORY_SEPARATOR) || ! is_file($publicPath)) {
                return null;
            }
            $path = $publicPath;
        }

        $mime = mime_content_type($path);
        if ($mime === false || ! str_starts_with($mime, 'image/')) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new \RuntimeException('Não foi possível ler o logótipo configurado da empresa.');
        }

        return 'data:'.$mime.';base64,'.base64_encode($contents);
    }
}
