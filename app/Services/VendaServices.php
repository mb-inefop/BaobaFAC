<?php

namespace App\Services;

use App\Exceptions\Business\PagamentoNegocioException;
use App\Exceptions\Business\VendaJaConcluidaException;
use App\Exceptions\Business\VendaSemItensException;
use App\Models\vendas;
use App\Repositories\PagamentoRepository;
use App\Repositories\VendaRepository;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VendaServices
{
    public function __construct(
        private VendaRepository $vendaRepository,
        private StockMovimentServices $stockMovimentServices,
        private VendaItemServices $vendaItemServices,
        private FacturaServices $facturaService,
        private PagamentoRepository $pagamentoRepository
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
            $items = $data['itens'] ?? [];
            usort($items, fn (array $left, array $right): int => (int) $left['produto_id'] <=> (int) $right['produto_id']
            );

            foreach ($items as $itemData) {
                $itemData['venda_id'] = $venda->id;
                $this->vendaItemServices->create($itemData);
            }

            app(AuditoriaServices::class)->record('Vendas', 'Criação de venda', $venda->id);

            return $this->vendaRepository->findOne($venda->id);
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

            if (($data['estado'] ?? null) === 'cancelada') {
                return $this->cancelPendingSale($venda);
            }

            if ($venda->factura()->exists()) {
                throw ValidationException::withMessages([
                    'estado' => 'Não é possível alterar uma venda associada a uma factura.',
                ]);
            }

            $allowedData = array_intersect_key($data, array_flip(['cliente_id']));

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

            $itensVenda = $venda->load('itens')->itens;

            if ($itensVenda->isEmpty()) {
                throw new VendaSemItensException(
                    'Não é possível concluir uma venda sem itens.'
                );
            }

            $confirmedAmount = $this->pagamentoRepository->confirmedForSale($venda->id)
                ->sum(fn ($payment): int => Money::toCents((string) $payment->valor));
            $total = Money::toCents((string) $venda->total);

            if ($confirmedAmount !== $total) {
                throw new PagamentoNegocioException(
                    'Os pagamentos confirmados devem corresponder exactamente ao total da venda para a concluir.'
                );
            }

            $reservedQuantities = $itensVenda
                ->groupBy('produto_id')
                ->map(fn ($items): int => (int) $items->sum('quantidade'))
                ->all();

            $this->stockMovimentServices->convertReservationsToOut(
                $reservedQuantities,
                "Venda {$venda->codigo_venda}"
            );

            $venda = $this->vendaRepository->updateStatus($venda, 'concluida');
            $this->facturaService->create($venda->id);
            app(AuditoriaServices::class)->record('Vendas', 'Conclusão de venda', $venda->id);

            return $venda;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $venda = $this->vendaRepository->findOneForUpdate($id);

            $this->cancelPendingSale($venda);

            return true;
        });
    }

    private function cancelPendingSale(vendas $venda): vendas
    {
        if ($venda->estado !== 'pendente') {
            throw ValidationException::withMessages([
                'estado' => 'Só vendas pendentes podem ser canceladas; os registos históricos são preservados.',
            ]);
        }

        if ($this->pagamentoRepository->hasConfirmedForSale($venda->id)) {
            throw ValidationException::withMessages([
                'estado' => 'Vendas com pagamentos confirmados exigem estorno antes do cancelamento.',
            ]);
        }

        $this->facturaService->cancelDraftForSale($venda->id);

        foreach ($this->pagamentoRepository->pendingForSaleForUpdate($venda->id) as $pagamento) {
            $this->pagamentoRepository->updateStatus($pagamento, 'cancelado');
            app(AuditoriaServices::class)->record(
                'Pagamentos',
                'Cancelamento de pagamento por cancelamento da venda',
                $pagamento->id
            );
        }

        $this->stockMovimentServices->changeReservations(
            $this->reservationChangesForSale($venda, -1)
        );

        $venda = $this->vendaRepository->updateStatus($venda, 'cancelada');
        app(AuditoriaServices::class)->record('Vendas', 'Cancelamento de venda', $venda->id);

        return $venda;
    }

    /**
     * @return array<int, int>
     */
    private function reservationChangesForSale(vendas $venda, int $direction): array
    {
        return $venda->itens()
            ->get(['produto_id', 'quantidade'])
            ->groupBy('produto_id')
            ->map(fn ($items): int => $direction * (int) $items->sum('quantidade'))
            ->all();
    }
}
