<?php

namespace App\Repositories;

use App\Models\FacturaItem;

class FacturaItemRepository
{
    public function create(array $request): FacturaItem
    {
        return FacturaItem::create($request);
    }
}