<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('categorias')]
#[Fillable(['nome', 'descricao', 'estado'])]
class Categoria extends Model
{
    //
}
