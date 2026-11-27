<?php

namespace App\Repositories;

use App\Models\Stock;
use Illuminate\Database\Eloquent\Collection;

class StockRepository
{
    public function getAll(): Collection
    {
        return Stock::with('produtos')->orderByDesc('id')->get();
    }

    public function findOne(int $id): Stock
    {
        return Stock::with('produtos')->findOrFail($id);
    }

    public function findOneForUpdate(int $id): Stock
    {
        return Stock::query()->lockForUpdate()->findOrFail($id);
    }

    public function findForProductsForUpdate(array $productIds): Collection
    {
        return Stock::query()
            ->whereIn('produto_id', $productIds)
            ->orderBy('produto_id')
            ->lockForUpdate()
            ->get()
            ->keyBy('produto_id');
    }

    public function create(array $data): Stock
    {
        return Stock::create($data);
    }

    public function update(Stock $stock, array $data): Stock
    {
        $stock->update($data);

        return $stock->refresh()->load('produtos');
    }

    public function delete(Stock $stock): bool
    {
        return (bool) $stock->delete();
    }
}
