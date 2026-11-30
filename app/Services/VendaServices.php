<?php

namespace App\Services;

use App\Exceptions\Business\PagamentoNegocioException;
use App\Exceptions\Business\ProdutoIndisponivelException;
use App\Exceptions\Business\VendaJaConcluidaException;
use App\Exceptions\Business\VendaSemItensException;
use App\Models\Produtos;
use App\Models\VendaItem;
use App\Models\vendas;
use App\Repositories\PagamentoRepository;
use App\Repositories\ProdutoRepository;
use App\Repositories\VendaItemRepository;
use App\Repositories\VendaRepository;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class VendaServices
{
    private const MAX_MINOR_UNITS = 999999999999999;

    public function __construct(
        private VendaRepository $vendaRepository,
        private ProdutoRepository $produtoRepository,
        private StockMovimentServices $stockMovimentServices,
        private FacturaServices $facturaService,
        private PagamentoRepository $pagamentoRepository,
        private VendaItemRepository $vendaItemRepository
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
                'codigo_venda' => 'VEN-' . Str::upper((string) Str::uuid()),
                'cliente_id' => $data['cliente_id'] ?? null,
                'user_id' => Auth::id(),
                'subtotal' => '0.00',
                'desconto_total' => '0.00',
                'total_iva' => '0.00',
                'total' => '0.00',
                'estado' => 'pendente',
            ]);
            $items = $data['itens'] ?? [];
            usort(
                $items,
                fn(array $left, array $right): int => (int) $left['produto_id'] <=> (int) $right['produto_id']
            );
            foreach ($items as $itemData) {
                $produto = $this->produtoRepository->findOneForUpdate((int) $itemData['produto_id']);
                $this->validarProduto($produto);
                $this->validarQuantidade((int) $itemData['quantidade']);
                $dadosItem = $this->calcularValoresItem(
                    $produto,
                    (int) $itemData['quantidade'],
                    $itemData['desconto'] ?? '0.00'
                );

                $this->stockMovimentServices->changeReservations([
                    $produto->id => (int) $itemData['quantidade'],
                ]);

                $dadosItem['venda_id'] = $venda->id;
                $this->vendaItemRepository->create($dadosItem);
            }

            //adiconar os valores totais da venda 
            $this->recalcularTotaisDaVenda($venda);
            app(AuditoriaServices::class)->record('Vendas', 'Criação de venda', $venda->id);

            return $this->vendaRepository->findOne($venda->id);
        });
    }

    public function getAllItens(int $id): Collection
    {
        $venda = $this->vendaItemRepository->getVenda($id);

        return $this->vendaItemRepository->getAllItemFromVenda($venda);
    }

    public function itemUpdate(int $id, array $data)
    {
        return DB::transaction(function () use ($id, $data): Collection {
            $venda = $this->vendaRepository->findOneForUpdate($id);

            if ($venda->estado !== 'pendente') {
                throw ValidationException::withMessages([
                    'estado' => 'Só é possível alterar itens de uma venda pendente.',
                ]);
            }

            $vendaItem = $this->vendaItemRepository->findOneForUpdate((int) $data['item_id']);

            if ((int) $vendaItem->venda_id !== $venda->id) {
                throw ValidationException::withMessages([
                    'item_id' => 'O item não pertence a esta venda.',
                ]);
            }

            $quantidade = (int) ($data['quantidade'] ?? $vendaItem->quantidade);
            $this->validarQuantidade($quantidade);
            $produto = $this->produtoRepository->findOneForUpdate((int) $vendaItem->produto_id);
            $this->validarProduto($produto);

            $dadosItem = $this->calcularValoresItem(
                $produto,
                $quantidade,
                $data['desconto'] ?? $vendaItem->desconto
            );
            $this->stockMovimentServices->changeReservations([
                $produto->id => $quantidade - (int) $vendaItem->quantidade,
            ]);
            $this->vendaItemRepository->update($vendaItem, $dadosItem);
            $this->recalcularTotaisDaVenda($venda);

            return $this->vendaItemRepository->getAllItemFromVenda($venda);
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
                ->sum(fn($payment): int => Money::toCents((string) $payment->valor));
            $total = Money::toCents((string) $venda->total);

            if ($confirmedAmount !== $total) {
                throw new PagamentoNegocioException(
                    'Os pagamentos confirmados devem corresponder exactamente ao total da venda para a concluir.'
                );
            }

            $reservedQuantities = $itensVenda
                ->groupBy('produto_id')
                ->map(fn($items): int => (int) $items->sum('quantidade'))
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
    public function destroyItem(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $item = $this->vendaItemRepository->findOne($id);
            $venda = $this->vendaRepository->findOneForUpdate((int) $item->venda_id);

            if ($venda->estado !== 'pendente') {
                throw ValidationException::withMessages([
                    'estado' => 'Apenas é possível remover itens de venda com estado pendente.',
                ]);
            }

            $item = $this->vendaItemRepository->findOneForUpdate($id);

            if (! $this->vendaItemRepository->delete($item)) {
                return false;
            }

            $this->stockMovimentServices->changeReservations([
                $item->produto_id => -(int) $item->quantidade,
            ]);
            $this->recalcularTotaisDaVenda($venda);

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
    private function validarProduto(Produtos $produto): void
    {
        if ($produto->estado !== 'activo') {
            throw new ProdutoIndisponivelException('O produto não está disponível.');
        }
    }

    private function validarQuantidade(int $quantidade): void
    {
        if ($quantidade < 1) {
            throw ValidationException::withMessages([
                'quantidade' => 'A quantidade deve ser, pelo menos, 1.',
            ]);
        }
    }

    /**
     * @return array{
     *     produto_id: int,
     *     descricao_produto: string,
     *     codigo_produto: string,
     *     quantidade: int,
     *     preco_unitario: string,
     *     desconto: string,
     *     taxa_iva: string,
     *     valor_iva: string,
     *     subtotal: string,
     *     total: string
     * }
     */
    private function calcularValoresItem(
        Produtos $produto,
        int $quantidade,
        string|int|float $desconto
    ): array {
        $descontoPontosBase = $this->decimalParaCentimos($desconto, 'desconto');
        $taxaIvaPontosBase = $this->decimalParaCentimos($produto->IVA, 'IVA');

        if ($descontoPontosBase > 10000) {
            throw ValidationException::withMessages([
                'desconto' => 'O desconto percentual deve estar entre 0 e 100.',
            ]);
        }

        if ($taxaIvaPontosBase > 10000) {
            throw ValidationException::withMessages([
                'IVA' => 'A taxa de IVA do produto deve estar entre 0 e 100.',
            ]);
        }

        $precoUnitarioCentimos = $this->decimalParaCentimos($produto->{'preço_venda'}, 'preço_venda');

        if ($precoUnitarioCentimos > intdiv(self::MAX_MINOR_UNITS, $quantidade)) {
            throw ValidationException::withMessages([
                'quantidade' => 'O valor total do item excede o limite monetário permitido.',
            ]);
        }

        $subtotalCentimos = $precoUnitarioCentimos * $quantidade;
        $descontoCentimos = $this->calcularPercentagem($subtotalCentimos, $descontoPontosBase);
        $baseIvaCentimos = $subtotalCentimos - $descontoCentimos;
        $valorIvaCentimos = $this->calcularPercentagem($baseIvaCentimos, $taxaIvaPontosBase);
        $totalCentimos = $baseIvaCentimos + $valorIvaCentimos;

        if ($totalCentimos > self::MAX_MINOR_UNITS) {
            throw ValidationException::withMessages([
                'quantidade' => 'O valor total do item excede o limite monetário permitido.',
            ]);
        }

        return [
            'produto_id' => $produto->id,
            'descricao_produto' => $produto->nome,
            'codigo_produto' => $produto->codigo_produto,
            'quantidade' => $quantidade,
            'preco_unitario' => $this->formatarCentimos($precoUnitarioCentimos),
            'desconto' => $this->formatarCentimos($descontoPontosBase),
            'taxa_iva' => $this->formatarCentimos($taxaIvaPontosBase),
            'valor_iva' => $this->formatarCentimos($valorIvaCentimos),
            'subtotal' => $this->formatarCentimos($subtotalCentimos),
            'total' => $this->formatarCentimos($totalCentimos),
        ];
    }

    private function recalcularTotaisDaVenda(vendas $venda): void
    {
        $subtotalCentimos = 0;
        $ivaCentimos = 0;
        $totalCentimos = 0;

        foreach ($venda->itens()->get() as $item) {
            $subtotalCentimos += $this->decimalParaCentimos($item->subtotal, 'subtotal');
            $ivaCentimos += $this->decimalParaCentimos($item->valor_iva, 'valor_iva');
            $totalCentimos += $this->decimalParaCentimos($item->total, 'total');

            if (
                $subtotalCentimos > self::MAX_MINOR_UNITS
                || $ivaCentimos > self::MAX_MINOR_UNITS
                || $totalCentimos > self::MAX_MINOR_UNITS
            ) {
                throw ValidationException::withMessages([
                    'total' => 'Os totais da venda excedem o limite monetário permitido.',
                ]);
            }
        }

        $descontoTotalCentimos = $subtotalCentimos + $ivaCentimos - $totalCentimos;

        if ($descontoTotalCentimos < 0 || $descontoTotalCentimos > self::MAX_MINOR_UNITS) {
            throw ValidationException::withMessages([
                'total' => 'Os valores dos itens não permitem calcular um desconto total válido.',
            ]);
        }

        $this->vendaRepository->updateTotals($venda, [
            'subtotal' => $this->formatarCentimos($subtotalCentimos),
            'desconto_total' => $this->formatarCentimos($descontoTotalCentimos),
            'total_iva' => $this->formatarCentimos($ivaCentimos),
            'total' => $this->formatarCentimos($totalCentimos),
        ]);
    }

    private function decimalParaCentimos(string|int|float $value, string $field): int
    {
        $value = is_float($value) ? number_format($value, 2, '.', '') : (string) $value;

        if (! preg_match('/\A\d+(?:\.\d{1,2})?\z/', $value)) {
            throw ValidationException::withMessages([
                $field => 'O valor deve ter no máximo duas casas decimais.',
            ]);
        }

        [$inteiro, $fracao] = array_pad(explode('.', $value, 2), 2, '');

        return ((int) $inteiro * 100) + (int) str_pad($fracao, 2, '0');
    }

    private function calcularPercentagem(int $valorCentimos, int $percentagemCentimos): int
    {
        $valorInteiro = intdiv($valorCentimos, 10000) * $percentagemCentimos;
        $resto = ($valorCentimos % 10000) * $percentagemCentimos;

        return $valorInteiro + intdiv($resto + 5000, 10000);
    }

    private function formatarCentimos(int $value): string
    {
        return intdiv($value, 100).'.'.str_pad((string) ($value % 100), 2, '0', STR_PAD_LEFT);
    }

    /**
     * @return array<int, int>
     */
    private function reservationChangesForSale(vendas $venda, int $direction): array
    {
        return $venda->itens()
            ->get(['produto_id', 'quantidade'])
            ->groupBy('produto_id')
            ->map(fn($items): int => $direction * (int) $items->sum('quantidade'))
            ->all();
    }
}
