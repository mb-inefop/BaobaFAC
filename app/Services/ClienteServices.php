<?php

namespace App\Services;

use App\Models\Cliente;
use App\Repositories\ClienteRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ClienteServices
{
    public function __construct(
        private ClienteRepository $clienteRepository
    ) {
    }

    public function getAll(): Collection
    {
        return $this->clienteRepository->getAll();
    }

    public function findOne(int $id): Cliente
    {
        return $this->clienteRepository->findOne($id);
    }

    public function create(array $data): Cliente
    {
        return DB::transaction(fn () => $this->clienteRepository->create($data));
    }

    public function update(int $id, array $data): Cliente
    {
        return DB::transaction(function () use ($id, $data): Cliente {
            $cliente = $this->clienteRepository->findOne($id);

            return $this->clienteRepository->update($cliente, $data);
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $cliente = $this->clienteRepository->findOne($id);

            return $this->clienteRepository->delete($cliente);
        });
    }
}
