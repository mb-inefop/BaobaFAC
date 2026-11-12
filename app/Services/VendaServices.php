<?php

namespace App\Services;

use App\Exceptions\Business\VendaJaConcluidaException;
use App\Exceptions\Business\VendaSemItensException;
use App\Models\vendas;
use App\Repositories\VendaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VendaServices
{
    public function __construct(
        private VendaRepository $vendaRepository,
        private StockMovimentServices $stockMovimentServices

    ) {}

    public function getAll(): Collection
    {
        return $this->vendaRepository->getAll();
    }

    public function findOne(int $id): vendas
    {
        return $this->vendaRepository->findOne($id);
    }

    public function create(array $data): vendas
    {
        return DB::transaction(function () use ($data): vendas {
            $venda = $this->vendaRepository->create([
                'codigo_venda' => 'VEN-'.Str::upper((string) Str::uuid()),
                'cliente_id' => $data['cliente_id'] ?? null,
                'user_id' => Auth::id(),
                'subtotal' => '0.00',
                'desconto_total' => '0.00',
                'total_iva' => '0.00',
                'total' => '0.00',
                'estado' => 'pendente',
            ]);

            app(AuditoriaServices::class)->record('Vendas', 'Criação de venda', $venda->id);

            return $venda;
        });
    }

    public function update(int $id, array $data): vendas
    {
        return DB::transaction(function () use ($id, $data): vendas {
            $venda = $this->vendaRepository->findOneForUpdate($id);

            if ($venda->estado !== 'pendente') {
                throw ValidationException::withMessages([
                    'estado' => 'Só é possível alterar uma venda pendente.',
                ]);
            }

            if (isset($data['estado']) && $data['estado'] !== 'cancelada') {
                throw ValidationException::withMessages([
                    'estado' => 'Só é possível cancelar uma venda pendente.',
                ]);
            }

            $allowedData = array_intersect_key($data, array_flip(['cliente_id', 'estado']));

            return $this->vendaRepository->update($venda, $allowedData);
        });
    }

    public function concluirVenda(int $id): vendas
    {
        return DB::transaction(function () use ($id): vendas {
            $venda = $this->vendaRepository->findOneForUpdate($id);

            if ($venda->estado === 'concluida') {
                throw new VendaJaConcluidaException(
                    'Esta venda já foi concluída.'
                );
            }

            if ($venda->estado !== 'pendente') {
                throw ValidationException::withMessages([
                    'estado' => 'Apenas vendas pendentes podem ser concluídas.',
                ]);
            }

            $itensVenda = $venda->load('itens.produto.stock')->itens;

            if ($itensVenda->isEmpty()) {
                throw new VendaSemItensException(
                    'Não é possível concluir uma venda sem itens.'
                );
            }

            foreach ($itensVenda as $item) {
                $stock = $item->produto?->stock;

                if (! $stock) {
                    throw ValidationException::withMessages([
                        'stock' => "O produto {$item->produto_id} não tem stock associado.",
                    ]);
                }

                $this->stockMovimentServices->create([
                    'stock_id' => $stock->id,
                    'tipo' => 'saida',
                    'quantidade' => $item->quantidade,
                    'motivo' => "Venda {$venda->codigo_venda}",
                ]);
            }

            $venda = $this->vendaRepository->updateStatus($venda, 'concluida');
            app(AuditoriaServices::class)->record('Vendas', 'Conclusão de venda', $venda->id);

            return $venda;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $venda = $this->vendaRepository->findOneForUpdate($id);

            if ($venda->estado === 'concluida') {
                throw ValidationException::withMessages([
                    'estado' => 'Uma venda concluída não pode ser eliminada.',
                ]);
            }

            return $this->vendaRepository->delete($venda);
        });
    }
}
