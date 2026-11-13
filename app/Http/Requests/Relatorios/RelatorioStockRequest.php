<?php

namespace App\Http\Requests\Relatorios;

class RelatorioStockRequest extends BaseRelatorioRequest
{
    protected function filterRules(): array
    {
        return [
            'produto_id' => ['sometimes', 'integer', 'min:1', 'exists:produtos,id'],
            'categoria_id' => ['sometimes', 'integer', 'min:1', 'exists:categorias,id'],
            'tipo_movimento' => ['sometimes', 'string', 'in:entrada,saida,ajuste'],
            'situacao_stock' => ['sometimes', 'string', 'in:baixo,esgotado,normal'],
        ];
    }
}
