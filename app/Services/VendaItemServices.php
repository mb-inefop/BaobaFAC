<?php

namespace App\Services;

use App\Exceptions\Business\ProdutoIndisponivelException;
use App\Models\Produtos;
use App\Models\VendaItem;
use App\Models\vendas;
use App\Repositories\PagamentoRepository;
use App\Repositories\ProdutoRepository;
use App\Repositories\VendaItemRepository;
use App\Repositories\VendaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VendaItemServices
{
    private const MAX_MINOR_UNITS = 999999999999999;

    public function __construct(
        private VendaItemRepository $vendaItemRepository,
        private ProdutoRepository $produtoRepository,
        private VendaRepository $vendaRepository,
        private PagamentoRepository $pagamentoRepository,
        private StockMovimentServices $stockMovimentServices,
        private UserServices $userServices,
    ) {}

    public function getAll(): Collection
    {
        return $this->vendaItemRepository->getAll();
    }

    public function findOne(int $id): VendaItem
    {
        return $this->vendaItemRepository->findOne($id);
    }

    public function create(array $data): VendaItem
    {
        return DB::transaction(function () use ($data): VendaItem {
            $venda = $this->vendaRepository->findOneForUpdate((int) $data['venda_id']);
            $this->assertVendaPendente($venda);

            $produto = $this->produtoRepository->findOneForUpdate((int) $data['produto_id']);
            $quantidade = (int) $data['quantidade'];
            $this->assertProdutoActivo($produto);
            $valores = $this->calcularValoresDoItem(
                $produto,
                $quantidade,
                $data['desconto'] ?? '0.00'
            );
            $this->stockMovimentServices->changeReservations([
                $produto->id => $quantidade,
            ]);
            $item = $this->vendaItemRepository->create([
                'venda_id' => $venda->id,
                ...$valores,
            ]);

            $this->recalcularTotaisDaVenda($venda);
            app(AuditoriaServices::class)->record('Vendas', 'Adição de item à venda', $venda->id);

            return $item;
        });
    }

    public function update(int $id, array $data): VendaItem
    {
        return DB::transaction(function () use ($id, $data): VendaItem {
            $itemAtual = $this->vendaItemRepository->findOne($id);
            $venda = $this->vendaRepository->findOneForUpdate((int) $itemAtual->venda_id);
            $this->assertVendaPendente($venda);

            $vendaItem = $this->vendaItemRepository->findOneForUpdate($id);
            $produto = $this->produtoRepository->findOneForUpdate(
                (int) ($data['produto_id'] ?? $vendaItem->produto_id)
            );
            $quantidade = (int) ($data['quantidade'] ?? $vendaItem->quantidade);
            $this->assertProdutoActivo($produto);
            $values = $this->calcularValoresDoItem(
                $produto,
                $quantidade,
                $data['desconto'] ?? $vendaItem->desconto
            );
            $reservationChanges = [];

            if ((int) $vendaItem->produto_id === $produto->id) {
                $reservationChanges[$produto->id] = $quantidade - (int) $vendaItem->quantidade;
            } else {
                $reservationChanges[(int) $vendaItem->produto_id] = -(int) $vendaItem->quantidade;
                $reservationChanges[$produto->id] = $quantidade;
            }

            $this->stockMovimentServices->changeReservations($reservationChanges);
            $vendaItem = $this->vendaItemRepository->update($vendaItem, [
                'produto_id' => $produto->id,
                ...$values,
            ]);

            $this->recalcularTotaisDaVenda($venda);
            app(AuditoriaServices::class)->record('Vendas', 'Actualização de item da venda', $venda->id);

            return $vendaItem;
        });
    }

    public function delete(
        int $vendaId,
        int $produtoId,
        string $credencial,
        ?int $quantidade = null,
        ?string $motivo = null
    ): array {
        return DB::transaction(function () use ($vendaId, $produtoId, $credencial, $quantidade, $motivo): array {
            $autorizador = $this->userServices->validateAuthorizationCredential($credencial);

            if (! $autorizador) {
                throw ValidationException::withMessages([
                    'credencial' => 'Credencial de autorização inválida.',
                ]);
            }

            $venda = $this->vendaRepository->findOneForUpdate($vendaId);
            $this->assertVendaPendente($venda);
            $itens = $this->vendaItemRepository->forSaleProductForUpdate($venda->id, $produtoId);

            if ($itens->isEmpty()) {
                throw (new ModelNotFoundException)->setModel(VendaItem::class);
            }

            $quantidadeDisponivel = (int) $itens->sum('quantidade');
            $quantidadeARemover = $quantidade ?? $quantidadeDisponivel;

            if ($quantidadeARemover < 1 || $quantidadeARemover > $quantidadeDisponivel) {
                throw ValidationException::withMessages([
                    'quantidade' => 'A quantidade a remover deve estar entre 1 e a quantidade actual do produto na venda.',
                ]);
            }

            $remaining = $quantidadeARemover;
            $affectedItemIds = [];

            foreach ($itens as $vendaItem) {
                if ($remaining === 0) {
                    break;
                }

                $quantidadeActual = (int) $vendaItem->quantidade;
                $removerDaLinha = min($remaining, $quantidadeActual);
                $affectedItemIds[] = $vendaItem->id;

                if ($removerDaLinha === $quantidadeActual) {
                    if (! $this->vendaItemRepository->delete($vendaItem)) {
                        throw ValidationException::withMessages([
                            'id' => 'Não foi possível remover o item da venda.',
                        ]);
                    }

                    app(AuditoriaServices::class)->recordAuthorizationRemoval(
                        'Vendas',
                        'Remoção de item da venda mediante autorização QR',
                        $venda->id,
                        $vendaItem->id,
                        (int) Auth::id(),
                        $autorizador->id,
                        $motivo
                    );
                } else {
                    $produto = $this->produtoRepository->findOneForUpdate($produtoId);
                    $valores = $this->calcularValoresDoItem(
                        $produto,
                        $quantidadeActual - $removerDaLinha,
                        $vendaItem->desconto
                    );
                    $this->vendaItemRepository->update($vendaItem, $valores);

                    app(AuditoriaServices::class)->recordAuthorizationRemoval(
                        'Vendas',
                        'Redução da quantidade do item mediante autorização QR',
                        $venda->id,
                        $vendaItem->id,
                        (int) Auth::id(),
                        $autorizador->id,
                        $motivo
                    );
                }

                $remaining -= $removerDaLinha;
            }

            $this->stockMovimentServices->changeReservations([
                $produtoId => -$quantidadeARemover,
            ]);
            $this->recalcularTotaisDaVenda($venda);

            return [
                'item_id' => $affectedItemIds[0],
                'item_ids' => $affectedItemIds,
                'venda_id' => $venda->id,
                'produto_id' => $produtoId,
                'quantidade_removida' => $quantidadeARemover,
                'quantidade_restante' => $quantidadeDisponivel - $quantidadeARemover,
                'autorizado_por' => $autorizador->name,
            ];
        });
    }

    private function assertVendaPendente(vendas $venda): void
    {
        if ($venda->estado !== 'pendente') {
            throw ValidationException::withMessages([
                'venda_id' => 'Só é possível alterar itens de uma venda pendente.',
            ]);
        }

        if ($venda->factura()->exists()) {
            throw ValidationException::withMessages([
                'venda_id' => 'Não é possível alterar itens associados a uma factura emitida.',
            ]);
        }

        if ($this->pagamentoRepository->hasUncancelledForSale($venda->id)) {
            throw ValidationException::withMessages([
                'venda_id' => 'Os itens não podem ser alterados depois de registar pagamentos; cancele os pendentes ou solicite estorno.',
            ]);
        }
    }

    private function assertProdutoActivo(Produtos $produto): void
    {
        if ($produto->estado !== 'activo') {
            throw new ProdutoIndisponivelException('O produto não está disponível.');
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
    private function calcularValoresDoItem(
        Produtos $produto,
        int $quantidade,
        string|int|float $desconto
    ): array {
        if ($quantidade < 1) {
            throw ValidationException::withMessages([
                'quantidade' => 'A quantidade deve ser, pelo menos, 1.',
            ]);
        }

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
}
