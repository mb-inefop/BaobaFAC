<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('vendas')]
#[Fillable(['codigo_venda', 'cliente_id', 'user_id', 'subtotal', 'desconto_total', 'total_iva', 'total', 'estado'])]
class vendas extends Model
{
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'desconto_total' => 'decimal:2',
            'total_iva' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function itens(): HasMany
    {
        return $this->hasMany(VendaItem::class, 'venda_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class, 'cliente_id');
    }

    public function factura(): HasOne
    {
        return $this->hasOne(Factura::class, 'venda_id');
    }

    public function pagamentos(): HasMany
    {
        return $this->hasMany(Pagamento::class, 'venda_id');
    }
}
