<?php

namespace App\Repositories;

use App\Models\MetodoPagamento;
use Illuminate\Database\Eloquent\Collection;

class MetodoPagamentoRepository
{
    public function getAll(): Collection
    {
        return MetodoPagamento::query()->orderBy('nome')->get();
    }

    public function findOne(int $id): MetodoPagamento
    {
        return MetodoPagamento::query()->findOrFail($id);
    }

    public function create(array $data): MetodoPagamento
    {
        return MetodoPagamento::create($data);
    }

    public function update(MetodoPagamento $metodo, array $data): MetodoPagamento
    {
        $metodo->update($data);

        return $metodo->refresh();
    }
}
