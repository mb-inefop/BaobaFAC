<?php

namespace App\Models;

use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('stocks')]
#[Fillable('produto_id', 'quantidade', 'quantidade_minima')]
class Stock extends Model
{
    /** @use HasFactory<StockFactory> */
    use HasFactory;

    public function produtos(): BelongsTo
    {
        return $this->belongsTo(Produtos::class, 'produto_id');
    }

    public function movimentos(): HasMany
    {
        return $this->hasMany(stockMoviment::class, 'stock_id');
    }
}
