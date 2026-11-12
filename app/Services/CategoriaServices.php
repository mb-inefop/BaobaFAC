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
    ) {}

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
        return DB::transaction(function () use ($data): Categoria {
            $categoria = $this->categoriaRepository->create($data);
            app(AuditoriaServices::class)->record('Categorias', 'Criação de categoria', $categoria->id);

            return $categoria;
        });
    }

    public function update(int $id, array $data): Categoria
    {
        return DB::transaction(function () use ($id, $data): Categoria {
            $categoria = $this->categoriaRepository->findOne($id);

            $categoria = $this->categoriaRepository->update($categoria, $data);
            app(AuditoriaServices::class)->record('Categorias', 'Actualização de categoria', $categoria->id);

            return $categoria;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $categoria = $this->categoriaRepository->findOne($id);
            app(AuditoriaServices::class)->record('Categorias', 'Eliminação de categoria', $categoria->id);

            return $this->categoriaRepository->delete($categoria);
        });
    }
}
