<?php

namespace App\Services;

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

            $saldoPosterior = match ($data['tipo']) {
                'entrada' => $saldoAnterior + $quantidade,
                'saida' => $saldoAnterior - $quantidade,
                'ajuste' => $quantidade,
            };

            if ($saldoPosterior < 0) {
                throw ValidationException::withMessages([
                    'quantidade' => 'A quantidade de saída não pode ser superior ao stock disponível.',
                ]);
            }

            $stock->quantidade = $saldoPosterior;
            $stock->save();

            return $this->stockMovimentRepository->create([
                'stock_id' => $stock->id,
                'user_id' => auth()->id(),
                'tipo' => $data['tipo'],
                'quantidade' => $quantidade,
                'saldo_anterior' => $saldoAnterior,
                'saldo_posterior' => $saldoPosterior,
                'motivo' => $data['motivo'] ?? null,                                                                                                                                                                                                                                                                 
            ]);                               
        });
    }                                                                                                                                                                                                                                                                                             
}
