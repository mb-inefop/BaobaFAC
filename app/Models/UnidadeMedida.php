<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

#[Table('unidade_medidas')]
#[Fillable(['nome', 'sigla'])]
class UnidadeMedida extends Model
{
}
