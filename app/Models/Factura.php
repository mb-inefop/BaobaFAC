<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('facturas')]
#[Fillable([
    'venda_id',
    'codigo_factura',
    'data_emissao',
    'empresa_nome',
    'empresa_nif',
    'empresa_endereco',
    'empresa_email',
    'empresa_telefone',
    'cliente_id',
    'cliente_nome',
    'cliente_nif',
    'cliente_endereco',
    'subtotal',
    'desconto_total',
    'total_iva',
    'total',
    'estado',
])]
class Factura extends Model
{
    protected function casts(): array
    {
        return [
            'data_emissao' => 'datetime',
            'subtotal' => 'decimal:2',
            'desconto_total' => 'decimal:2',
            'total_iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function venda(): BelongsTo
    {
        return $this->belongsTo(vendas::class, 'venda_id');
    }

    public function itens(): HasMany
    {
        return $this->hasMany(FacturaItem::class, 'factura_id');
    }
}
