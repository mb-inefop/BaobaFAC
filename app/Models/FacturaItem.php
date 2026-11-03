<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


#[Table('factura_itens')]
#[Fillable('factura_id', 'venda_item_id', 'descricao', 'codigo_produto', 'quantidade', 'preco_unitario', 'desconto', 'taxa_iva', 'valor_iva', 'subtotal', 'total') ]
class FacturaItem extends Model
{
    protected function casts(): array
    {
        return [
            'quantidade' => 'decimal:3',
            'preco_unitario' => 'decimal:2',
            'desconto' => 'decimal:2',
            'taxa_iva' => 'decimal:2',
            'valor_iva' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function factura(): BelongsTo
    {
        return $this->belongsTo(Factura::class, 'factura_id');
    }

    public function vendaItem(): BelongsTo
    {
        return $this->belongsTo(VendaItem::class, 'venda_item_id');
    }
}
