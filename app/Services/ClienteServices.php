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
    ) {}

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
        return DB::transaction(function () use ($data): Cliente {
            $cliente = $this->clienteRepository->create($data);
            app(AuditoriaServices::class)->record('Clientes', 'Criação de cliente', $cliente->id);

            return $cliente;
        });
    }

    public function update(int $id, array $data): Cliente
    {
        return DB::transaction(function () use ($id, $data): Cliente {
            $cliente = $this->clienteRepository->findOne($id);

            $deactivated = ($data['estado'] ?? null) === 'Inactivo' && $cliente->estado !== 'Inactivo';
            $cliente = $this->clienteRepository->update($cliente, $data);
            app(AuditoriaServices::class)->record(
                'Clientes',
                $deactivated ? 'Desactivação de cliente' : 'Actualização de cliente',
                $cliente->id
            );

            return $cliente;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $cliente = $this->clienteRepository->findOne($id);
            app(AuditoriaServices::class)->record('Clientes', 'Desactivação/eliminação de cliente', $cliente->id);

            return $this->clienteRepository->delete($cliente);
        });
    }
}
