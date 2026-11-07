<?php

namespace App\Services;

use App\Models\MetodoPagamento;
use App\Repositories\MetodoPagamentoRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class MetodoPagamentoService
{
    public function __construct(private MetodoPagamentoRepository $metodoPagamentoRepository) {}

    public function getAll(): Collection
    {
        return $this->metodoPagamentoRepository->getAll();
    }

    public function findOne(int $id): MetodoPagamento
    {
        return $this->metodoPagamentoRepository->findOne($id);
    }

    public function create(array $data): MetodoPagamento
    {
        return DB::transaction(fn (): MetodoPagamento => $this->metodoPagamentoRepository->create($data));
    }

    public function update(int $id, array $data): MetodoPagamento
    {
        return DB::transaction(function () use ($id, $data): MetodoPagamento {
            $metodo = $this->metodoPagamentoRepository->findOne($id);

            return $this->metodoPagamentoRepository->update($metodo, $data);
        });
    }
}
