<?php

namespace App\Services;

use App\Models\Factura;
use App\Models\VendaItem;
use App\Repositories\FacturaItemRepository;
use Illuminate\Database\Eloquent\Collection;

class FacturaItemServices
{
    public function __construct(
        private FacturaItemRepository $facturaItemRepository
    ) {}

    /**
     * @param  Collection<int, VendaItem>  $vendaItens
     */
    public function create(Collection $vendaItens, Factura $factura): void
    {
        foreach ($vendaItens as $item) {
            $this->facturaItemRepository->create([
                'factura_id' => $factura->id,
                'venda_item_id' => $item->id,
                'descricao' => $item->descricao_produto ?? $item->produto->nome,
                'codigo_produto' => $item->codigo_produto ?? $item->produto->codigo_produto,
                'quantidade' => $item->quantidade,
                'preco_unitario' => $item->preco_unitario,
                'desconto' => $item->desconto,
                'taxa_iva' => $item->taxa_iva,
                'valor_iva' => $item->valor_iva,
                'subtotal' => $item->subtotal,
                'total' => $item->total,
            ]);
        }
    }
}
