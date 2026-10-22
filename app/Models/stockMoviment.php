<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('stock_movements')]
#[Fillable('stock_id', 'user_id', 'tipo', 'quantidade', 'saldo_anterior', 'saldo_posterior', 'motivo')]
class stockMoviment extends Model
{
    public function stock(): BelongsTo
    {
        return $this->belongsTo(Stock::class, 'stock_id');
    }
}
