<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="utf-8">
    <title>Factura {{ $factura->codigo_factura }}</title>
    <style>
        @page {
            margin: 32px 38px;
        }

        body {
            color: #202a35;
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            line-height: 1.45;
        }

        h1,
        h2,
        p {
            margin: 0;
        }

        .header {
            border-bottom: 2px solid #236b55;
            margin-bottom: 22px;
            padding-bottom: 14px;
        }

        .company-name {
            color: #236b55;
            font-size: 19px;
            font-weight: bold;
        }

        .muted {
            color: #65717c;
        }

        .invoice-title {
            color: #236b55;
            font-size: 22px;
            margin: 20px 0 4px;
        }

        .details {
            margin-bottom: 22px;
            width: 100%;
        }

        .details td {
            vertical-align: top;
            width: 50%;
        }

        .section-title {
            color: #236b55;
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 5px;
            text-transform: uppercase;
        }

        table.items {
            border-collapse: collapse;
            margin-bottom: 18px;
            width: 100%;
        }

        .items th {
            background: #236b55;
            color: #fff;
            font-weight: bold;
            text-align: left;
        }

        .items th,
        .items td {
            border: 1px solid #d6dde1;
            padding: 7px 6px;
        }

        .items tr:nth-child(even) td {
            background: #f5f8f6;
        }

        .number {
            text-align: right !important;
            white-space: nowrap;
        }

        .totals {
            margin-left: auto;
            width: 100%;
        }

        .totals td {
            padding: 4px 2px;
        }

        .grand-total td {
            border-top: 2px solid #236b55;
            color: #236b55;
            font-size: 13px;
            font-weight: bold;
            padding-top: 8px;
        }

        .footer {
            border-top: 1px solid #d6dde1;
            color: #65717c;
            margin-top: 35px;
            padding-top: 9px;
            text-align: center;
        }
    </style>
</head>

<body>
    <div class="header">
        <p class="company-name">{{ $factura->empresa_nome }}</p>
        <p>NO DO CONTRIBUENTE : {{ $factura->empresa_nif }}</p>
        @if ($factura->empresa_email)
        <p>{{ $factura->empresa_email }}</p>
        @endif
        <p class="muted">N.º {{ $factura->codigo_factura }}</p>
        <p class="muted">Data de emissão: {{ $factura->data_emissao->format('d/m/Y H:i') }}</p>

    </div>



    <table class="details">
        <tr>
            <td>
                <p class="section-title">Facturado a</p>
                <p>{{ $factura->cliente_nome ?: 'Consumidor final' }}</p>
                @if ($factura->cliente_nif)
                <p>NIF: {{ $factura->cliente_nif }}</p>
                @endif
                @if ($factura->cliente_endereco)
                <p>{{ $factura->cliente_endereco }}</p>
                @endif
            </td>
            <td>
                <p class="section-title">Referência</p>
                <p>Venda n.º {{ $factura->venda_id }}</p>
                <p>Estado: {{ $factura->estado }}</p>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Código</th>
                <th>Descrição</th>
                <th class="number">Qtd.</th>
                <th class="number">Preço unitário</th>
                <th class="number">IVA (%)</th>
               <th class="number">Valor IVA</th>
                <th class="number">Desc. (%)</th>
                <th class="number">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($factura->itens as $item)
            <tr>
                <td>{{ $item->codigo_produto ?: '—' }}</td>
                <td>{{ $item->descricao }}</td>
                <td class="number">{{ $item->quantidade }}</td>
                <td class="number">{{ $item->preco_unitario }} Kz</td>
                <td class="number">{{ $item->taxa_iva }}%</td>
                <td class="number">{{ $item->valor_iva }} Kz</td>
                <td class="number">{{ $item->desconto }}%</td>
                <td class="number">{{ $item->total }} Kz</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="number">{{ $factura->subtotal }} Kz</td>
        </tr>
        <tr>
            <td>Desconto total</td>
            <td class="number">{{ $factura->desconto_total }} Kz</td>
        </tr>
        <tr>
            <td>IVA</td>
            <td class="number">{{ $factura->total_iva }} Kz</td>
        </tr>
      
    </table>
   
     <table class="totals">
 @foreach ($pagamentos as $pagamento)
        <tr>
            <td>Metodo de Pagamento</td>
            <td class="number">{{ $pagamento->metodoPagamento->nome }}</td>
        </tr>
          <tr>
            <td>Referencia do Pagamento</td>
            <td class="number">{{ $pagamento->referencia }}</td>
        </tr>
        <tr>
            <td>Valor a Pagar</td>
            <td class="number">{{ number_format($pagamento->valor, 2, ',', '.') }} Kz</td>
        </tr>
        <tr>
            <td>Valor Recebido</td>
            <td class="number">{{ number_format($pagamento->valor_recebido, 2, ',', '.') }} Kz</td>
        </tr>
         <tr>
            <td>Troco</td>
            <td class="number">{{ number_format($pagamento->troco, 2, ',', '.') }} Kz</td>
        </tr>
        <tr class="grand-total">
            <td>Valor Pago</td>
            <td class="number">{{ number_format($totalPago, 2, ',', '.') }} Kz</td>
                </tr>
    @endforeach

    </table>

    <div class="footer">Emitida em {{ date('d/m/Y H:i:s') }}</div>
</body>

</html>