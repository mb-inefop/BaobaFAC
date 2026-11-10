<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'venda_id',
    'metodo_pagamento_id',
    'codigo_pagamento',
    'valor',
    'valor_recebido',
    'troco',
    'referencia',
    'estado',
    'observacoes',
    'registrado_por',
    'confirmado_por',
    'confirmado_em',
])]
class Pagamento extends Model
{
    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'valor_recebido' => 'decimal:2',
            'troco' => 'decimal:2',
            'confirmado_em' => 'datetime',
        ];
    }

    public function venda(): BelongsTo
    {
        return $this->belongsTo(vendas::class, 'venda_id');
    }

    public function metodoPagamento(): BelongsTo
    {
        return $this->belongsTo(MetodoPagamento::class, 'metodo_pagamento_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function confirmadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmado_por');
    }
}
