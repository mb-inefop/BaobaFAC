<?php

namespace App\Services;

use App\Models\Categoria;
use App\Repositories\CategoriaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class CategoriaServices
{
    public function __construct(
        private CategoriaRepository $categoriaRepository
    ) {
    }

    public function getAll(): Collection
    {
        return $this->categoriaRepository->getAll();
    }

    public function findOne(int $id): Categoria
    {
        return $this->categoriaRepository->findOne($id);
    }

    public function create(array $data): Categoria
    {
        return DB::transaction(fn () => $this->categoriaRepository->create($data));
    }

    public function update(int $id, array $data): Categoria
    {
        return DB::transaction(function () use ($id, $data): Categoria {
            $categoria = $this->categoriaRepository->findOne($id);

            return $this->categoriaRepository->update($categoria, $data);
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $categoria = $this->categoriaRepository->findOne($id);

            return $this->categoriaRepository->delete($categoria);
        });
    }
}
