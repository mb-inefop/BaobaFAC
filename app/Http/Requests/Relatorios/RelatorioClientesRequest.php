<?php

namespace App\Http\Requests\Relatorios;

class RelatorioClientesRequest extends BaseRelatorioRequest
{
    protected function filterRules(): array
    {
        return [
            'cliente_id' => ['sometimes', 'integer', 'min:1', 'exists:clientes,id'],
            'tipo_cliente' => ['sometimes', 'string', 'in:particular,empresa'],
        ];
    }
}
