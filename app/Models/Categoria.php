<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('categorias')]
#[Fillable(['nome', 'descricao', 'estado'])]
class Categoria extends Model
{
    public function produtos(): HasMany
    {
        return $this->hasMany(Produtos::class, 'id_categoria');
    }
}
