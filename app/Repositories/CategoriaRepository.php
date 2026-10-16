<?php

namespace App\Repositories;

use App\Models\Categoria;
use Illuminate\Database\Eloquent\Collection;

class CategoriaRepository
{
    public function getAll(): Collection
    {
        return Categoria::orderByDesc('id')->get();
    }

    public function findOne(int $id): Categoria
    {
        return Categoria::findOrFail($id);
    }

    public function create(array $data): Categoria
    {
        return Categoria::create($data);
    }

    public function update(Categoria $categoria, array $data): Categoria
    {
        $categoria->update($data);

        return $categoria->refresh();
    }

    public function delete(Categoria $categoria): bool
    {
        return (bool) $categoria->delete();
    }
}
