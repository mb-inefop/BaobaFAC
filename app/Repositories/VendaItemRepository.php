<?php

namespace App\Repositories;

use App\Models\VendaItem;
use Illuminate\Database\Eloquent\Collection;

class VendaItemRepository
{
    public function getAll(): Collection
    {
        return VendaItem::orderByDesc('id')->get();
    }

    public function findOne(int $id): VendaItem
    {
        return VendaItem::findOrFail($id);
    }

    public function findOneForUpdate(int $id): VendaItem
    {
        return VendaItem::query()->lockForUpdate()->findOrFail($id);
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
