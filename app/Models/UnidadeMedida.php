<?php

namespace App\Models;

use Database\Factories\UnidadeMedidaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('unidade_medidas')]
#[Fillable(['nome', 'sigla'])]
class UnidadeMedida extends Model
{
    /** @use HasFactory<UnidadeMedidaFactory> */
    use HasFactory;

    public function produtos(): HasMany
    {
        return $this->hasMany(Produtos::class, 'id_unidade');
    }
}
