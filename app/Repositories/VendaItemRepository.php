<?php

namespace App\Repositories;

use App\Models\VendaItem;
use Illuminate\Database\Eloquent\Collection;
use App\Models\vendas;

class VendaItemRepository
{
    public function getAll(): Collection
    {
        return VendaItem::orderByDesc('id')->get();
    }

     public function getAllItemFromVenda(vendas $venda){
            return vendaItem::where('venda_id', $venda->id)->get();
        }

        public function getVenda(int $id)
        {
            return vendas::where('id', $id)->first();
        }
    public function findOne(int $id): VendaItem
    {
        return VendaItem::findOrFail($id);
    }

    public function findOneForUpdate(int $id): VendaItem
    {
        return VendaItem::query()->lockForUpdate()->findOrFail($id);
    }

    public function forSaleProductForUpdate(int $vendaId, int $produtoId): Collection
    {
        return VendaItem::query()
            ->where('venda_id', $vendaId)
            ->where('produto_id', $produtoId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }
    public function updateQuantidade(VendaItem $vendaItem, array $data)
    {
        $vendaItem->update($data);
        return $vendaItem->refresh();

    }    
    public function create(array $data): VendaItem
    {
        return VendaItem::create($data);
    }

    public function update(VendaItem $vendaItem, array $data): VendaItem
    {
        $vendaItem->update($data);

        return $vendaItem->refresh();
    }

    public function delete(VendaItem $vendaItem): bool
    {
        return (bool) $vendaItem->delete();
    }
}
