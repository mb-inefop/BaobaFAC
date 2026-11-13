<?php

namespace App\Http\Requests\Relatorios;

class RelatorioProdutosRequest extends BaseRelatorioRequest
{
    protected function filterRules(): array
    {
        return [
            'produto_id' => ['sometimes', 'integer', 'min:1', 'exists:produtos,id'],
            'categoria_id' => ['sometimes', 'integer', 'min:1', 'exists:categorias,id'],
            'estado' => ['sometimes', 'string', 'in:activo,inactivo'],
        ];
    }
}
