<?php

namespace App\Repositories;

use App\Models\Stock;
use Illuminate\Database\Eloquent\Collection;

class StockRepository
{
    public function getAll(): Collection
    {
        return Stock::orderByDesc('id')->get();
    }

    public function findOne(int $id): Stock
    {
        return Stock::findOrFail($id);
    }

    public function create(array $data): Stock
    {
        return Stock::create($data);
    }

    public function update(Stock $stock, array $data): Stock
    {
        $stock->update($data);

        return $stock->refresh();
    }

    public function delete(Stock $stock): bool
    {
        return (bool) $stock->delete();
    }
}
