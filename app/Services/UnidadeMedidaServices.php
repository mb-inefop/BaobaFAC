<?php

namespace App\Services;

use App\Models\UnidadeMedida;
use App\Repositories\UnidadeMedidaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class UnidadeMedidaServices
{
    public function __construct(
        private UnidadeMedidaRepository $unidadeMedidaRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->unidadeMedidaRepository->getAll();
    }

    public function findOne(int $id): UnidadeMedida
    {
        return $this->unidadeMedidaRepository->findOne($id);
    }

    public function create(array $data): UnidadeMedida
    {
        return DB::transaction(function () use ($data): UnidadeMedida {
            $unidade = $this->unidadeMedidaRepository->create($data);
            app(AuditoriaServices::class)->record('Unidades de medida', 'Criação de unidade de medida', $unidade->id);

            return $unidade;
        });
    }

    public function update(int $id, array $data): UnidadeMedida
    {
        return DB::transaction(function () use ($id, $data): UnidadeMedida {
            $unidadeMedida = $this->unidadeMedidaRepository->findOne($id);

            $unidadeMedida = $this->unidadeMedidaRepository->update($unidadeMedida, $data);
            app(AuditoriaServices::class)->record('Unidades de medida', 'Actualização de unidade de medida', $unidadeMedida->id);

            return $unidadeMedida;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $unidadeMedida = $this->unidadeMedidaRepository->findOne($id);
            app(AuditoriaServices::class)->record('Unidades de medida', 'Eliminação de unidade de medida', $unidadeMedida->id);

            return $this->unidadeMedidaRepository->delete($unidadeMedida);
        });
    }
}
