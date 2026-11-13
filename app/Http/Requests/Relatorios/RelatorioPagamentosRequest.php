<?php

namespace App\Http\Requests\Relatorios;

class RelatorioPagamentosRequest extends BaseRelatorioRequest
{
    protected function filterRules(): array
    {
        return [
            'cliente_id' => ['sometimes', 'integer', 'min:1', 'exists:clientes,id'],
            'operador_id' => ['sometimes', 'integer', 'min:1', 'exists:users,id'],
            'metodo_pagamento_id' => ['sometimes', 'integer', 'min:1', 'exists:metodos_pagamento,id'],
            'estado' => ['sometimes', 'string', 'in:pendente,confirmado,cancelado'],
        ];
    }
}
