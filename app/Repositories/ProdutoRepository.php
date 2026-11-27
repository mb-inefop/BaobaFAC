<?php

namespace App\Repositories;

use App\Models\Produtos;
use Illuminate\Database\Eloquent\Collection;

class ProdutoRepository
{
    public function getAll(): Collection
    {
        return Produtos::orderByDesc('id')->get();
    }

    public function findOne(int $id): Produtos
    {
        return Produtos::findOrFail($id);
    }

    public function findOneForUpdate(int $id): Produtos
    {
        return Produtos::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $request)
    {
        return Produtos::create($request);
    }

    public function update(Produtos $produto, array $produtoRequest): Produtos
    {
        $produto->update($produtoRequest);

        return $produto->refresh();
    }

    public function delete(Produtos $produto): bool
    {
        return (bool) $produto->delete();
    }
}
