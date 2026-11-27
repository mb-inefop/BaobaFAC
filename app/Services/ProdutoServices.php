<?php

namespace App\Services;

use App\Models\Produtos;
use App\Repositories\ProdutoRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProdutoServices
{
    public function __construct(
        private ProdutoRepository $produtoRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->produtoRepository->getAll();
    }

    public function findOne(int $id): Produtos
    {
        return $this->produtoRepository->findOne($id);
    }

    public function create(array $produtoRequest): Produtos
    {
        return DB::transaction(function () use ($produtoRequest) {
            $codigoProduto = 'PROD-'.random_int(1000, 9999);
            $codigoBarra = random_int(10000000, 999999999);
            $produtoRequest['codigo_barra'] = $codigoBarra;
            $produtoRequest['codigo_produto'] = $codigoProduto;

            $produto = $this->produtoRepository->create($produtoRequest);
            app(AuditoriaServices::class)->record('Produtos', 'Criação de produto', $produto->id);

            return $produto;
        }
        );
    }

    public function update(int $id, array $produtoRequest): Produtos
    {
        return DB::transaction(function () use ($id, $produtoRequest): Produtos {
            $produto = $this->produtoRepository->findOneForUpdate($id);
            $oldPrice = [
                'preço_compra' => $produto->{'preço_compra'},
                'preço_venda' => $produto->{'preço_venda'},
            ];
            $deactivated = ($produtoRequest['estado'] ?? null) === 'inactivo'
                && $produto->estado !== 'inactivo';
            $priceChanged = collect(array_keys($oldPrice))->contains(
                fn (string $field): bool => array_key_exists($field, $produtoRequest)
                    && $this->normalizePrice((string) $produtoRequest[$field])
                        !== $this->normalizePrice((string) $oldPrice[$field])
            );
            $hasOtherChanges = array_diff(array_keys($produtoRequest), ['preço_compra', 'preço_venda']) !== [];

            $produto = $this->produtoRepository->update($produto, $produtoRequest);

            if ($hasOtherChanges && ! $deactivated) {
                app(AuditoriaServices::class)->record('Produtos', 'Actualização de produto', $produto->id);
            }
            if ($priceChanged) {
                app(AuditoriaServices::class)->record('Produtos', 'Alteração de preços do produto', $produto->id);
            }
            if ($deactivated) {
                app(AuditoriaServices::class)->record('Produtos', 'Desactivação de produto', $produto->id);
            }

            return $produto;
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $produto = $this->produtoRepository->findOneForUpdate($id);

            if ($produto->itens_venda()->exists()) {
                throw ValidationException::withMessages([
                    'produto' => 'Não é possível eliminar um produto associado ao histórico de vendas.',
                ]);
            }

            $stock = $produto->stock()->first();

            if (
                $stock
                && (
                    (int) $stock->quantidade_reservada > 0
                    || $stock->movimentos()->exists()
                )
            ) {
                throw ValidationException::withMessages([
                    'produto' => 'Não é possível eliminar um produto com reservas ou movimentos de stock.',
                ]);
            }

            app(AuditoriaServices::class)->record('Produtos', 'Desactivação/eliminação de produto', $produto->id);

            return $this->produtoRepository->delete($produto);
        });
    }

    private function normalizePrice(string $price): string
    {
        [$whole, $fraction] = array_pad(explode('.', $price, 2), 2, '');

        return (ltrim($whole, '0') ?: '0').'.'.str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
