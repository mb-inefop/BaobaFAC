<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('venda_itens')]
#[Fillable([
    'venda_id',
    'produto_id',
    'descricao_produto',
    'codigo_produto',
    'quantidade',
    'preco_unitario',
    'desconto',
    'taxa_iva',
    'valor_iva',
    'subtotal',
    'total',
])]
class VendaItem extends Model
{
    protected function casts(): array
    {
        return [
            'preco_unitario' => 'decimal:2',
            'desconto' => 'decimal:2',
            'taxa_iva' => 'decimal:2',
            'valor_iva' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function venda(): BelongsTo
    {
        return $this->belongsTo(vendas::class, 'venda_id');
    }

    public function produto(): BelongsTo
    {
        return $this->belongsTo(Produtos::class, 'produto_id');
    }
}
