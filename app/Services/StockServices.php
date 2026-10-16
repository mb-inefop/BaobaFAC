<?php

namespace App\Services;

use App\Models\Stock;
use App\Repositories\StockRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class StockServices
{
    public function __construct(
        private StockRepository $stockRepository
    ) {
    }

    public function getAll(): Collection
    {
        return $this->stockRepository->getAll();
    }

    public function findOne(int $id): Stock
    {
        return $this->stockRepository->findOne($id);
    }

    public function create(array $data): Stock
    {
        return DB::transaction(fn () => $this->stockRepository->create($data));
    }

    public function update(int $id, array $data): Stock
    {
        return DB::transaction(function () use ($id, $data): Stock {
            $stock = $this->stockRepository->findOne($id);

            return $this->stockRepository->update($stock, $data);
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $stock = $this->stockRepository->findOne($id);

            return $this->stockRepository->delete($stock);
        });
    }
}
