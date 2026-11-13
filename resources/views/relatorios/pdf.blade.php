<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <title>{{ $relatorio['titulo'] }}</title>
    <style>
        @page {
            margin: 30px 36px 48px;
        }

        body {
            color: #202a35;
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            line-height: 1.45;
        }

        h1, h2, p {
            margin: 0;
        }

        .header {
            border-bottom: 2px solid #236b55;
            margin-bottom: 18px;
            padding-bottom: 12px;
        }

        .company {
            color: #236b55;
            font-size: 17px;
            font-weight: bold;
        }

        .logo {
            float: right;
            max-height: 58px;
            max-width: 130px;
        }

        .chart {
            break-inside: avoid;
            height: 260px;
            margin: 10px 0 18px;
            page-break-inside: avoid;
            width: 100%;
        }

        .chart canvas {
            height: 100% !important;
            width: 100% !important;
        }

        .muted {
            color: #65717c;
        }

        .title {
            color: #236b55;
            font-size: 20px;
            margin: 16px 0 4px;
        }

        .meta {
            margin-top: 6px;
        }

        .indicators {
            border-collapse: collapse;
            margin: 14px 0 18px;
            width: 100%;
        }

        .indicators td {
            border: 1px solid #d6dde1;
            padding: 6px;
            width: 50%;
        }

        .indicator-label {
            color: #65717c;
            display: block;
            font-size: 8px;
        }

        .indicator-value {
            color: #236b55;
            font-size: 12px;
            font-weight: bold;
        }

        h2 {
            color: #236b55;
            font-size: 12px;
            margin: 15px 0 6px;
        }

        table.details {
            border-collapse: collapse;
            margin-bottom: 10px;
            width: 100%;
        }

        .details th {
            background: #236b55;
            color: #fff;
            text-align: left;
        }

        .details th, .details td {
            border: 1px solid #d6dde1;
            padding: 5px;
        }

        .details tr:nth-child(even) td {
            background: #f5f8f6;
        }

        .empty {
            background: #f5f8f6;
            border: 1px solid #d6dde1;
            padding: 9px;
        }

        .observations {
            margin-top: 8px;
        }

        .footer {
            border-top: 1px solid #d6dde1;
            bottom: -28px;
            color: #65717c;
            font-size: 8px;
            left: 0;
            position: fixed;
            right: 0;
            text-align: center;
        }

        .footer:after {
            content: " · Página " counter(page) " de " counter(pages);
        }
    </style>
</head>

<body>
    <div class="header">
        @if ($logoDataUri)
            <img class="logo" src="{{ $logoDataUri }}" alt="Logotipo">
        @endif
        <p class="company">{{ $empresa?->nome ?? 'Empresa não configurada' }}</p>
        @if ($empresa?->nif)
            <p>NIF: {{ $empresa->nif }}</p>
        @endif
        @if ($empresa?->endereco)
            <p>{{ $empresa->endereco }}</p>
        @endif
        @if ($empresa?->telefone || $empresa?->email)
            <p class="muted">{{ $empresa?->telefone }}{{ $empresa?->telefone && $empresa?->email ? ' · ' : '' }}{{ $empresa?->email }}</p>
        @endif

        <h1 class="title">{{ $relatorio['titulo'] }}</h1>
        <p>Período: {{ \Carbon\Carbon::parse($relatorio['periodo']['data_inicio'])->format('d/m/Y') }} a {{ \Carbon\Carbon::parse($relatorio['periodo']['data_fim'])->format('d/m/Y') }} ({{ ucfirst($relatorio['periodo']['periodo']) }})</p>
        <p class="meta muted">Emitido em {{ $emitidoEm->format('d/m/Y H:i:s') }} · Responsável: {{ $utilizador }}</p>
    </div>

    <h2>Indicadores resumidos</h2>
    <table class="indicators">
        @foreach (array_chunk($relatorio['indicadores'], 2, true) as $row)
            <tr>
                @foreach ($row as $label => $value)
                    <td>
                        <span class="indicator-label">{{ $label }}</span>
                        @php($isAmount = str_contains(strtolower($label), 'valor') || str_contains(strtolower($label), 'ticket') || str_contains(strtolower($label), 'iva') || str_contains(strtolower($label), 'troco'))
                        <span class="indicator-value">{{ is_numeric($value) ? number_format((float) $value, $isAmount ? 2 : 0, ',', '.') : $value }}{{ $isAmount ? ' Kz' : '' }}</span>
                    </td>
                @endforeach
                @if (count($row) === 1)
                    <td></td>
                @endif
            </tr>
        @endforeach
    </table>

    @php($hasRows = false)
    @foreach ($relatorio['tabelas'] as $titulo => $rows)
        @if (count($rows) > 0)
            @php($hasRows = true)
            <h2>{{ $titulo }}</h2>
            <table class="details">
                <thead>
                    <tr>
                        @foreach (array_keys((array) $rows[0]) as $column)
                            <th>{{ ucfirst(str_replace('_', ' ', $column)) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ((array) $row as $column => $value)
                                @php($isAmount = str_contains(strtolower($column), 'valor') || str_contains(strtolower($column), 'total') || str_contains(strtolower($column), 'iva') || str_contains(strtolower($column), 'troco') || str_contains(strtolower($column), 'preco'))
                                <td>
                                    @if (is_numeric($value))
                                        {{ number_format((float) $value, $isAmount || fmod((float) $value, 1) !== 0.0 ? 2 : 0, ',', '.') }}{{ $isAmount ? ' Kz' : '' }}
                                    @else
                                        {{ $value ?? '—' }}
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endforeach

    @if (! $hasRows)
        <p class="empty">Não existem registos detalhados para apresentar no período seleccionado.</p>
    @endif

    @foreach ($charts as $index => $chart)
        <h2>{{ $chart['title'] }}</h2>
        <div class="chart">
            <canvas id="report-chart-{{ $index }}"></canvas>
        </div>
    @endforeach

    <h2>Observações</h2>
    <div class="observations">
        @foreach ($relatorio['observacoes'] as $observacao)
            <p>• {{ $observacao }}</p>
        @endforeach
    </div>

    <div class="footer">
        {{ $empresa?->nome ?? 'BaobaFac' }} · {{ $relatorio['titulo'] }}
    </div>

    <script>
        window.__reportChartsReady = {{ $charts === [] ? 'true' : 'false' }};
        window.__reportCharts = {!! $chartsJson !!};
    </script>
    @if ($chartJs)
        <script>
            const chartLibrary = document.createElement('script');
            chartLibrary.textContent = atob('{{ $chartJs }}');
            document.head.appendChild(chartLibrary);

            window.__reportCharts.forEach((chart, index) => {
                new Chart(document.getElementById(`report-chart-${index}`), {
                    type: chart.type,
                    data: {
                        labels: chart.labels,
                        datasets: chart.datasets.map(dataset => ({
                            ...dataset,
                            fill: dataset.fill ?? chart.type === 'line',
                            tension: chart.type === 'line' ? 0.25 : 0,
                        })),
                    },
                    options: {
                        animation: false,
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' },
                        },
                        scales: {
                            y: { beginAtZero: true },
                            y1: {
                                beginAtZero: true,
                                position: 'right',
                                grid: { drawOnChartArea: false },
                            },
                        },
                    },
                });
            });

            requestAnimationFrame(() => requestAnimationFrame(() => {
                window.__reportChartsReady = true;
            }));
        </script>
    @else
        <script>window.__reportChartsReady = true;</script>
    @endif
</body>

</html>
