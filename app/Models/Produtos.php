<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('produtos')]
#[Fillable('nome','descrição', 'marca', 'codigo_produto', 'codigo_barra', 'preço_compra','preço_venda', 'id_categoria', 'IVA','id_unidade', 'id_stock', 'min_stock', 'estado')]
class Produtos extends Model
{
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class, 'id_stock');
    }

    public function unidade_medida(): BelongsTo
    {
        return $this->belongsTo(UnidadeMedida::class, 'id_unidade');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }
}
