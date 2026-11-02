<?php

namespace App\Repositories;

use App\Models\vendas;

class VendaRepository
{
    public function getAll()
    {
        return vendas::orderByDesc('id')->get();
    }

    public function findOne(int $id)
    {
        return vendas::findOrFail($id);
    }

    public function findOneForUpdate(int $id): vendas
    {
        return vendas::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $request)
    {
        return vendas::create($request);
    }

    public function update(vendas $venda, array $vendaRequest): vendas
    {
        $venda->update($vendaRequest);

        return $venda->refresh();
    }

    public function updateTotals(vendas $venda, array $totals): vendas
    {
        $venda->update($totals);

        return $venda->refresh();
    }

    public function updateStatus(vendas $venda, string $status): vendas
    {
        $venda->estado = $status;
        $venda->save();

        return $venda->refresh();
    }

    public function delete(vendas $venda): bool
    {
        return (bool) $venda->delete();
    }
}
