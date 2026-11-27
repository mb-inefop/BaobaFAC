<?php

namespace App\Repositories;

use App\Models\MetodoPagamento;
use App\Models\Pagamento;
use App\Models\vendas;
use Illuminate\Database\Eloquent\Collection;

class PagamentoRepository
{
    public function getAll(): Collection
    {
        return Pagamento::query()
            ->with(['venda', 'metodoPagamento', 'registradoPor', 'confirmadoPor'])
            ->orderByDesc('id')
            ->get();
    }

    public function findOne(int $id): Pagamento
    {
        return Pagamento::query()
            ->with(['venda', 'metodoPagamento', 'registradoPor', 'confirmadoPor'])
            ->findOrFail($id);
    }

    public function findForUpdate(int $id): Pagamento
    {
        return Pagamento::query()->lockForUpdate()->findOrFail($id);
    }

    public function forSale(int $vendaId): Collection
    {
        return Pagamento::query()
            ->with(['metodoPagamento', 'registradoPor', 'confirmadoPor'])
            ->where('venda_id', $vendaId)
            ->orderByDesc('id')
            ->get();
    }

    public function confirmedForSale(int $vendaId): Collection
    {
        return Pagamento::query()
            ->where('venda_id', $vendaId)
            ->where('estado', 'confirmado')
            ->get(['valor']);
    }

    public function hasConfirmedForSale(int $vendaId): bool
    {
        return Pagamento::query()
            ->where('venda_id', $vendaId)
            ->where('estado', 'confirmado')
            ->exists();
    }

    public function pendingForSaleForUpdate(int $vendaId): Collection
    {
        return Pagamento::query()
            ->where('venda_id', $vendaId)
            ->where('estado', 'pendente')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    public function hasUncancelledForSale(int $vendaId): bool
    {
        return Pagamento::query()
            ->where('venda_id', $vendaId)
            ->whereIn('estado', ['pendente', 'confirmado'])
            ->exists();
    }

    public function activeMetodo(int $id): ?MetodoPagamento
    {
        return MetodoPagamento::query()
            ->whereKey($id)
            ->where('estado', 'activo')
            ->first();
    }

    public function create(array $data): Pagamento
    {
        return Pagamento::create($data);
    }

    public function updateStatus(Pagamento $pagamento, string $status): Pagamento
    {
        $pagamento->estado = $status;
        $pagamento->save();

        return $pagamento->refresh();
    }

    public function findSaleForUpdate(int $id): vendas
    {
        return vendas::query()->lockForUpdate()->findOrFail($id);
    }

    public function findSale(int $id): vendas
    {
        return vendas::query()->findOrFail($id);
    }

    public function findForFacture(int $vendaId): ?Pagamento
    {
        return Pagamento::query()
            ->where('venda_id', $vendaId)
            ->where('estado', 'confirmado')
            ->first();
    }
}
