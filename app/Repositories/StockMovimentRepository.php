<?php

namespace App\Repositories;

use App\Models\stockMoviment;
use Illuminate\Database\Eloquent\Collection;

class StockMovimentRepository
{
    public function getAll(?int $stockId = null): Collection
    {
        return stockMoviment::with('stock')
            ->when($stockId !== null, fn ($query) => $query->where('stock_id', $stockId))
            ->orderByDesc('id')
            ->get();
    }

    public function findOne(int $id): stockMoviment
    {
        return stockMoviment::with('stock')->findOrFail($id);
    }

    public function create(array $data): stockMoviment
    {
        return stockMoviment::create($data)->load('stock');
    }
}
