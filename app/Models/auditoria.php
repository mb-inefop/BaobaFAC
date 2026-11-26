<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('auditoria')]
#[Fillable([
    'operacao_realizada',
    'modulo_alterado',
    'user_id',
    'entidade_id',
    'operador_id',
    'autorizado_por',
    'venda_id',
    'item_id',
    'motivo',
])]
class auditoria extends Model {}
