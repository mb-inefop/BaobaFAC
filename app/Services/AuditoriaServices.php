<?php

namespace App\Services;

use App\Models\auditoria;
use App\Repositories\auditoriaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditoriaServices
{
    public function __construct(private auditoriaRepository $auditoriaRepository) {}

    public function getAll(): Collection
    {
        return $this->auditoriaRepository->getAll();
    }

    public function getOne(int $id): ?auditoria
    {
        return $this->auditoriaRepository->getOne($id);

    }

    public function getByModule(string $module): Collection
    {
        return $this->auditoriaRepository->getByModule($module);
    }

    public function getByEntity(string $module, int $entityId): Collection
    {
        return $this->auditoriaRepository->getByEntity($module, $entityId);
    }

    public function getByUser(int $userId): Collection
    {
        return $this->auditoriaRepository->getByUser($userId);
    }

    public function record(string $module, string $operation, ?int $entityId): auditoria
    {
        return $this->auditoriaRepository->create([
            'operacao_realizada' => Str::limit($operation, 255, ''),
            'modulo_alterado' => $module,
            'user_id' => Auth::id(),
            'entidade_id' => $entityId,
        ]);
    }

    public function recordAuthorizationRemoval(
        string $module,
        string $operation,
        int $saleId,
        int $itemId,
        int $operatorId,
        int $authorizerId,
        ?string $reason
    ): auditoria {
        return $this->auditoriaRepository->create([
            'operacao_realizada' => Str::limit($operation, 255, ''),
            'modulo_alterado' => $module,
            'user_id' => $operatorId,
            'entidade_id' => $saleId,
            'operador_id' => $operatorId,
            'autorizado_por' => $authorizerId,
            'venda_id' => $saleId,
            'item_id' => $itemId,
            'motivo' => $reason,
        ]);
    }
}
