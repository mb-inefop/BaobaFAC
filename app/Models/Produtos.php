<?php

namespace App\Models;

use Database\Factories\ProdutosFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Table('produtos')]
#[Fillable('nome', 'descrição', 'marca', 'codigo_produto', 'codigo_barra', 'preço_compra', 'preço_venda', 'id_categoria', 'IVA', 'id_unidade', 'estado')]
class Produtos extends Model
{
    /** @use HasFactory<ProdutosFactory> */
    use HasFactory;

    public function unidade_medida(): BelongsTo
    {
        return $this->belongsTo(UnidadeMedida::class, 'id_unidade');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria');
    }

    public function stock(): HasOne
    {
        return $this->hasOne(Stock::class, 'produto_id');
    }

    public function itens_venda(): HasMany
    {
        return $this->hasMany(VendaItem::class, 'produto_id');
    }
}
