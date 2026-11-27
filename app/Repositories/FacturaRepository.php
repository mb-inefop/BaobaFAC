<?php

namespace App\Repositories;

use App\Exceptions\Business\FacturaNaoEncontradaException;
use App\Models\Factura;
use Illuminate\Database\Eloquent\Collection;

class FacturaRepository
{
    public function getAll(): Collection
    {
        return Factura::with('itens')->orderByDesc('id')->get();
    }

    public function findOne(int $id): Factura
    {
        return Factura::with('itens')->findOrFail($id);
    }

    public function findByReference(string $reference): Factura
    {
        $reference = trim($reference);

        if (ctype_digit($reference)) {
            $factura = Factura::with('itens')->find((int) $reference);

            if (! $factura) {
                $factura = Factura::with('itens')
                    ->where('venda_id', (int) $reference)
                    ->first();
            }
        } else {
            $factura = Factura::with('itens')
                ->where('codigo_factura', $reference)
                ->first();
        }

        if (! $factura) {
            throw new FacturaNaoEncontradaException(
                'Factura não encontrada. Informe o ID, o código da factura ou o ID da venda associada.'
            );
        }

        return $factura;
    }

    public function findOneForUpdate(int $id): Factura
    {
        return Factura::query()->lockForUpdate()->findOrFail($id);
    }

    public function create(array $request): Factura
    {
        return Factura::create($request);
    }

    public function findOneWithItems(int $id): Factura
    {
        return Factura::with('itens')->findOrFail($id);
    }

    public function findForSale(int $vendaId): ?Factura
    {
        return Factura::query()->where('venda_id', $vendaId)->first();
    }

    public function findForSaleForUpdate(int $vendaId): ?Factura
    {
        return Factura::query()
            ->where('venda_id', $vendaId)
            ->lockForUpdate()
            ->first();
    }

    public function updateStatus(Factura $factura, string $status): Factura
    {
        $factura->estado = $status;
        $factura->save();

        return $factura->refresh();
    }
}
