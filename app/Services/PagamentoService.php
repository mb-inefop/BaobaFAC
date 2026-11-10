<?php

namespace App\Services;

use App\Exceptions\Business\PagamentoNegocioException;
use App\Models\Pagamento;
use App\Repositories\PagamentoRepository;
use App\Repositories\VendaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PagamentoService
{
    public function __construct(
        private PagamentoRepository $pagamentoRepository,
        private VendaRepository $vendaRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->pagamentoRepository->getAll();
    }

    public function findOne(int $id): Pagamento
    {
        return $this->pagamentoRepository->findOne($id);
    }

    public function forSale(int $vendaId): Collection
    {
        $this->pagamentoRepository->findSale($vendaId);

        return $this->pagamentoRepository->forSale($vendaId);
    }

    public function financialSituation(int $vendaId): array
    {
        $venda = $this->pagamentoRepository->findSale($vendaId);
        $recebido = $this->confirmedAmountInCents($vendaId);
        $total = $this->toCents((string) $venda->total);
        $emDivida = max(0, $total - $recebido);

        return [
            'venda_id' => $venda->id,
            'valor_total' => $this->fromCents($total),
            'valor_recebido' => $this->fromCents($recebido),
            'valor_em_divida' => $this->fromCents($emDivida),
            'estado_financeiro' => $emDivida === 0
                ? 'paga'
                : ($recebido > 0 ? 'parcial' : 'pendente'),
        ];
    }

    public function create(int $vendaId, array $data): Pagamento
    {
        return DB::transaction(function () use ($vendaId, $data): Pagamento {
            $venda = $this->vendaRepository->findOneForUpdate($vendaId);

            if ($venda->estado !== 'concluida') {
                throw new PagamentoNegocioException(
                    'Só é possível registar pagamentos em vendas concluídas.'
                );
            }

            $metodo = $this->pagamentoRepository->activeMetodo((int) $data['metodo_pagamento_id']);

            if (! $metodo) {
                throw new PagamentoNegocioException(
                    'O método de pagamento não existe ou está inactivo.'
                );
            }

            $valor = $this->toCents($data['valor']);
            if ($valor <= 0) {
                throw new PagamentoNegocioException('O valor do pagamento deve ser superior a zero.');
            }

            $total = $this->toCents((string) $venda->total);

            $recebido = $this->confirmedAmountInCents($venda->id);

            $valorEmDivida = $total - $recebido;

            $valorRecebido = $this->toCents((string) $data['valor']);

            if ($valorEmDivida <= 0) {
                throw new PagamentoNegocioException(
                    'Não é possível registar pagamentos em vendas já pagas.'
                );
            }

            if ($data['metodo_pagamento_id'] === 1) {

                $valorAplicado = min($valorRecebido, $valorEmDivida);

                $troco = max(0, $valorRecebido - $valorEmDivida);
            } else {

                if ($valorRecebido > $valorEmDivida) {
                    throw new PagamentoNegocioException(
                        'O valor do pagamento é superior ao valor ainda em dívida.'
                    );
                }

                $valorAplicado = $valorRecebido;
                $troco = 0;
            }

            $data['valor'] = $this->fromCents($valorAplicado);
            $data['troco'] = $this->fromCents($troco);
            $confirmado = $metodo->codigo === 'dinheiro';
            $pagamento = $this->pagamentoRepository->create([
                'venda_id' => $venda->id,
                'metodo_pagamento_id' => $metodo->id,
                'codigo_pagamento' => 'PAG-' . Str::upper((string) Str::ulid()),
                'valor' => $data['valor'],
                'troco' => $data['troco'] ?? null,
                'referencia' => $data['referencia'] ?? null, //TRX, MCE, TPA, DEP, CSH
                'estado' => $confirmado ? 'confirmado' : 'pendente',
                'observacoes' => $data['observacoes'] ?? null,
                'registrado_por' => Auth::id(),
                'confirmado_por' => $confirmado ? Auth::id() : null,
                'confirmado_em' => $confirmado ? now() : null,
            ]);

            return $this->pagamentoRepository->findOne($pagamento->id);
        });
    }

    public function confirm(int $id): Pagamento
    {
        return DB::transaction(function () use ($id): Pagamento {
            $pagamento = $this->pagamentoRepository->findOne($id);
            $venda = $this->pagamentoRepository->findSaleForUpdate($pagamento->venda_id);
            $pagamento = $this->pagamentoRepository->findForUpdate($id);

            if ($venda->estado !== 'concluida') {
                throw new PagamentoNegocioException(
                    'Só é possível confirmar pagamentos de vendas concluídas.'
                );
            }

            if ($pagamento->estado !== 'pendente') {
                throw new PagamentoNegocioException(
                    'Só é possível confirmar pagamentos que estejam pendentes.'
                );
            }

            $recebido = $this->confirmedAmountInCents($venda->id);
            $total = $this->toCents((string) $venda->total);
            $valor = $this->toCents((string) $pagamento->valor);

            if ($valor > $total - $recebido) {
                throw new PagamentoNegocioException(
                    'O pagamento não pode ser confirmado porque excede o valor ainda em dívida.'
                );
            }

            $pagamento->estado = 'confirmado';
            $pagamento->confirmado_por = Auth::id();
            $pagamento->confirmado_em = now();
            $pagamento->save();

            return $this->pagamentoRepository->findOne($pagamento->id);
        });
    }

    private function confirmedAmountInCents(int $vendaId): int
    {
        return $this->pagamentoRepository->confirmedForSale($vendaId)
            ->sum(fn(Pagamento $pagamento): int => $this->toCents((string) $pagamento->valor));
    }

    private function toCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100) . '.' . str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
