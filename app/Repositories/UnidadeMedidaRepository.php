<?php

namespace App\Repositories;

use App\Models\UnidadeMedida;
use Illuminate\Database\Eloquent\Collection;

class UnidadeMedidaRepository
{
    public function getAll(): Collection
    {
        return UnidadeMedida::orderByDesc('id')->get();
    }

    public function findOne(int $id): UnidadeMedida
    {
        return UnidadeMedida::findOrFail($id);
    }

    public function create(array $data): UnidadeMedida
    {
        return UnidadeMedida::create($data);
    }

    public function update(UnidadeMedida $unidadeMedida, array $data): UnidadeMedida
    {
        $unidadeMedida->update($data);

        return $unidadeMedida->refresh();
    }

    public function delete(UnidadeMedida $unidadeMedida): bool
    {
        return (bool) $unidadeMedida->delete();
    }
}
