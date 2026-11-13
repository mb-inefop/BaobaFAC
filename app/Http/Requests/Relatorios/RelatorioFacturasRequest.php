<?php

namespace App\Http\Requests\Relatorios;

class RelatorioFacturasRequest extends BaseRelatorioRequest
{
    protected function filterRules(): array
    {
        return [
            'cliente_id' => ['sometimes', 'integer', 'min:1', 'exists:clientes,id'],
            'estado' => ['sometimes', 'string', 'in:emitida,cancelada'],
        ];
    }
}
