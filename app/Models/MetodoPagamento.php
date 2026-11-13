<?php

namespace App\Models;

use Database\Factories\MetodoPagamentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('metodos_pagamento')]
#[Fillable(['nome', 'codigo', 'estado'])]
class MetodoPagamento extends Model
{
    /** @use HasFactory<MetodoPagamentoFactory> */
    use HasFactory;

    public function pagamentos(): HasMany
    {
        return $this->hasMany(Pagamento::class, 'metodo_pagamento_id');
    }
}
