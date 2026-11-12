<?php

namespace App\Repositories;

use App\Models\auditoria;
use Illuminate\Database\Eloquent\Collection;

class auditoriaRepository
{
    public function getAll(): Collection
    {
        return auditoria::query()->latest('id')->get();
    }

    public function getOne(int $id): ?auditoria
    {
        return auditoria::query()->find($id);
    }

    public function getByModule(string $module): Collection
    {
        return auditoria::query()->where('modulo_alterado', $module)->latest('id')->get();
    }

    public function getByEntity(string $module, int $entityId): Collection
    {
        return auditoria::query()
            ->where('modulo_alterado', $module)
            ->where('entidade_id', $entityId)
            ->latest('id')
            ->get();
    }

    public function getByUser(int $userId): Collection
    {
        return auditoria::query()->where('user_id', $userId)->latest('id')->get();
    }

    public function create(array $data): auditoria
    {
        return auditoria::query()->create($data);
    }
}
