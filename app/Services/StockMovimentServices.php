<?php

namespace App\Services;

use App\Exceptions\Business\StockInsuficienteException;
use App\Models\Stock;
use App\Models\stockMoviment;
use App\Repositories\StockMovimentRepository;
use App\Repositories\StockRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovimentServices
{
    public function __construct(
        private StockMovimentRepository $stockMovimentRepository,
        private StockRepository $stockRepository
    ) {}

    public function getAll(?int $stockId = null): Collection
    {
        return $this->stockMovimentRepository->getAll($stockId);
    }

    public function findOne(int $id): stockMoviment
    {
        return $this->stockMovimentRepository->findOne($id);
    }

    public function create(array $data): stockMoviment
    {
        return DB::transaction(function () use ($data): stockMoviment {
            $stock = $this->stockRepository->findOneForUpdate((int) $data['stock_id']);
            $saldoAnterior = (int) $stock->quantidade;
            $quantidade = (int) $data['quantidade'];

            if ($quantidade < 0 || ($quantidade === 0 && $data['tipo'] !== 'ajuste')) {
                throw ValidationException::withMessages([
                    'quantidade' => 'A quantidade do movimento deve ser superior a zero.',
                ]);
            }

            $saldoPosterior = match ($data['tipo']) {
                'entrada' => $saldoAnterior + $quantidade,
                'saida' => $saldoAnterior - $quantidade,
                'ajuste' => $quantidade,
            };

            if ($saldoPosterior < (int) $stock->quantidade_reservada) {
                throw ValidationException::withMessages([
                    'quantidade' => 'O movimento não pode consumir stock reservado para vendas pendentes.',
                ]);
            }

            $stock->quantidade = $saldoPosterior;
            $stock->save();

            return $this->recordMovement(
                $stock,
                $data['tipo'],
                $quantidade,
                $saldoAnterior,
                $saldoPosterior,
                $data['motivo'] ?? null
            );
        });
    }

    /**
     * Apply signed reservation changes keyed by product ID.
     *
     * @param  array<int, int>  $changes
     */
    public function changeReservations(array $changes): void
    {
        $changes = $this->normalizeProductQuantities($changes);

        if ($changes === []) {
            return;
        }

        DB::transaction(function () use ($changes): void {
            $stocks = $this->stockRepository->findForProductsForUpdate(array_keys($changes));

            foreach ($changes as $productId => $change) {
                /** @var Stock|null $stock */
                $stock = $stocks->get($productId);

                if (! $stock) {
                    throw ValidationException::withMessages([
                        'stock' => "O produto {$productId} não tem stock associado.",
                    ]);
                }

                $reserved = (int) $stock->quantidade_reservada;
                $available = (int) $stock->quantidade - $reserved;

                if ($change > 0 && $available < $change) {
                    throw new StockInsuficienteException(
                        'Quantidade solicitada superior ao stock disponível para reserva.'
                    );
                }

                if ($reserved + $change < 0) {
                    throw ValidationException::withMessages([
                        'stock' => "A reserva do produto {$productId} não pode ficar negativa.",
                    ]);
                }
            }

            foreach ($changes as $productId => $change) {
                /** @var Stock $stock */
                $stock = $stocks->get($productId);
                $stock->quantidade_reservada = (int) $stock->quantidade_reservada + $change;
                $stock->save();
            }
        });
    }

    /**
     * Convert product reservations into physical stock exits.
     *
     * @param  array<int, int>  $quantities
     */
    public function convertReservationsToOut(array $quantities, string $reason): void
    {
        $quantities = $this->normalizeProductQuantities($quantities);
        $quantities = array_filter($quantities, fn (int $quantity): bool => $quantity > 0);

        if ($quantities === []) {
            return;
        }

        DB::transaction(function () use ($quantities, $reason): void {
            $stocks = $this->stockRepository->findForProductsForUpdate(array_keys($quantities));

            foreach ($quantities as $productId => $quantity) {
                /** @var Stock|null $stock */
                $stock = $stocks->get($productId);

                if (
                    ! $stock
                    || (int) $stock->quantidade_reservada < $quantity
                    || (int) $stock->quantidade < $quantity
                ) {
                    throw ValidationException::withMessages([
                        'stock' => "A reserva do produto {$productId} não está disponível para concluir a venda.",
                    ]);
                }
            }

            foreach ($quantities as $productId => $quantity) {
                /** @var Stock $stock */
                $stock = $stocks->get($productId);
                $saldoAnterior = (int) $stock->quantidade;
                $saldoPosterior = $saldoAnterior - $quantity;
                $stock->quantidade = $saldoPosterior;
                $stock->quantidade_reservada = (int) $stock->quantidade_reservada - $quantity;
                $stock->save();

                $this->recordMovement(
                    $stock,
                    'saida',
                    $quantity,
                    $saldoAnterior,
                    $saldoPosterior,
                    $reason
                );
            }
        });
    }

    /**
     * @param  array<int, int>  $quantities
     * @return array<int, int>
     */
    private function normalizeProductQuantities(array $quantities): array
    {
        $normalized = [];

        foreach ($quantities as $productId => $quantity) {
            $productId = (int) $productId;
            $quantity = (int) $quantity;

            if ($productId > 0 && $quantity !== 0) {
                $normalized[$productId] = ($normalized[$productId] ?? 0) + $quantity;
            }
        }

        ksort($normalized, SORT_NUMERIC);

        return $normalized;
    }

    private function recordMovement(
        Stock $stock,
        string $type,
        int $quantity,
        int $previousBalance,
        int $nextBalance,
        ?string $reason
    ): stockMoviment {
        $movement = $this->stockMovimentRepository->create([
            'stock_id' => $stock->id,
            'user_id' => auth()->id(),
            'tipo' => $type,
            'quantidade' => $quantity,
            'saldo_anterior' => $previousBalance,
            'saldo_posterior' => $nextBalance,
            'motivo' => $reason,
        ]);

        $operation = match ($type) {
            'entrada' => 'Entrada',
            'saida' => 'Saída',
            'ajuste' => 'Ajuste',
        };
        app(AuditoriaServices::class)->record(
            'Stock',
            "{$operation} de stock: {$quantity} unidades",
            $stock->id
        );

        return $movement;
    }
}
