<?php

namespace App\Models;

use Database\Factories\EmpresaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Table('empresa')]
#[Fillable('nome', 'nif', 'endereco', 'telefone', 'email', 'logo')]
class Empresa extends Model
{
    /** @use HasFactory<EmpresaFactory> */
    use HasFactory;
}
