<?php

namespace App\Http\Requests\Relatorios;

class RelatorioVendasRequest extends BaseRelatorioRequest
{
    protected function filterRules(): array
    {
        return [
            'cliente_id' => ['sometimes', 'integer', 'min:1', 'exists:clientes,id'],
            'operador_id' => ['sometimes', 'integer', 'min:1', 'exists:users,id'],
            'produto_id' => ['sometimes', 'integer', 'min:1', 'exists:produtos,id'],
            'estado' => ['sometimes', 'string', 'in:pendente,concluida,cancelada'],
        ];
    }
}
