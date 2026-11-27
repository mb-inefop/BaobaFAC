<?php

namespace App\Services;

use App\Models\Stock;
use App\Repositories\StockMovimentRepository;
use App\Repositories\StockRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockServices
{
    public function __construct(
        private StockRepository $stockRepository,
        private StockMovimentRepository $stockMovimentRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->stockRepository->getAll();
    }

    public function findOne(int $id): Stock
    {
        return $this->stockRepository->findOne($id);
    }

    public function create(array $data): Stock
    {
        return DB::transaction(function () use ($data): Stock {
            $stock = $this->stockRepository->create($data);

            if ($stock->quantidade > 0) {
                $this->stockMovimentRepository->create([
                    'stock_id' => $stock->id,
                    'user_id' => auth()->id(),
                    'tipo' => 'ajuste',
                    'quantidade' => $stock->quantidade,
                    'saldo_anterior' => 0,
                    'saldo_posterior' => $stock->quantidade,
                    'motivo' => 'Saldo inicial',
                ]);
                app(AuditoriaServices::class)->record('Stock', 'Ajuste inicial de stock', $stock->id);
            }

            return $stock->load('produtos');
        });
    }

    public function update(int $id, array $data): Stock
    {
        return DB::transaction(function () use ($id, $data): Stock {
            $stock = $this->stockRepository->findOneForUpdate($id);
            $saldoAnterior = (int) $stock->quantidade;

            if (
                isset($data['produto_id'])
                && (int) $data['produto_id'] !== (int) $stock->produto_id
                && (
                    (int) $stock->quantidade_reservada > 0
                    || $stock->movimentos()->exists()
                )
            ) {
                throw ValidationException::withMessages([
                    'produto_id' => 'Não é possível reassociar stock com reservas ou movimentos históricos.',
                ]);
            }

            if (
                isset($data['quantidade'])
                && (int) $data['quantidade'] < (int) $stock->quantidade_reservada
            ) {
                throw ValidationException::withMessages([
                    'quantidade' => 'O saldo não pode ficar abaixo da quantidade reservada para vendas pendentes.',
                ]);
            }

            $stock = $this->stockRepository->update($stock, $data);
            $saldoPosterior = (int) $stock->quantidade;

            if ($saldoAnterior !== $saldoPosterior) {
                $this->stockMovimentRepository->create([
                    'stock_id' => $stock->id,
                    'user_id' => auth()->id(),
                    'tipo' => 'ajuste',
                    'quantidade' => $saldoPosterior,
                    'saldo_anterior' => $saldoAnterior,
                    'saldo_posterior' => $saldoPosterior,
                    'motivo' => 'Ajuste directo do stock',
                ]);
                app(AuditoriaServices::class)->record(
                    'Stock',
                    "Ajuste de stock: {$saldoAnterior} para {$saldoPosterior}",
                    $stock->id
                );
            }

            return $stock;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $stock = $this->stockRepository->findOneForUpdate($id);

            if ((int) $stock->quantidade_reservada > 0) {
                throw ValidationException::withMessages([
                    'stock' => 'Não é possível eliminar stock reservado para vendas pendentes.',
                ]);
            }

            if ($stock->movimentos()->exists()) {
                throw ValidationException::withMessages([
                    'stock' => 'Não é possível eliminar stock com movimentos históricos.',
                ]);
            }

            return $this->stockRepository->delete($stock);
        });
    }
}
