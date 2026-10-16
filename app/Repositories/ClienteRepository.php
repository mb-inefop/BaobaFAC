<?php

namespace App\Repositories;

use App\Models\Cliente;
use Illuminate\Database\Eloquent\Collection;

class ClienteRepository
{
    public function getAll(): Collection
    {
        return Cliente::orderByDesc('id')->get();
    }

    public function findOne(int $id): Cliente
    {
        return Cliente::findOrFail($id);
    }

    public function create(array $data): Cliente
    {
        return Cliente::create($data);
    }

    public function update(Cliente $cliente, array $data): Cliente
    {
        $cliente->update($data);

        return $cliente->refresh();
    }

    public function delete(Cliente $cliente): bool
    {
        return (bool) $cliente->delete();
    }
}
