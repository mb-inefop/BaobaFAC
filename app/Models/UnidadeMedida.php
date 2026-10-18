<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('unidade_medidas')]
#[Fillable(['nome', 'sigla'])]
class UnidadeMedida extends Model
{
    public function produtos():HasMany{
        return $this->hasMany(Produtos::class, 'id_unidade');
    }
}
