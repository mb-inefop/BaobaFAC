<?php

namespace App\Services;

use App\Exceptions\Business\PagamentoNegocioException;
use App\Models\Pagamento;
use App\Repositories\PagamentoRepository;
use App\Repositories\VendaRepository;
use App\Support\Money;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PagamentoService
{
    public function __construct(
        private PagamentoRepository $pagamentoRepository,
        private VendaRepository $vendaRepository,
        private VendaServices $vendaServices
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
        $total = Money::toCents((string) $venda->total);
        $emDivida = max(0, $total - $recebido);

        return [
            'venda_id' => $venda->id,
            'valor_total' => Money::fromCents($total),
            'valor_recebido' => Money::fromCents($recebido),
            'valor_em_divida' => Money::fromCents($emDivida),
            'estado_financeiro' => $emDivida === 0
                ? 'paga'
                : ($recebido > 0 ? 'parcial' : 'pendente'),
        ];
    }

    public function create(int $vendaId, array $data): Pagamento
    {
        try {
            $pagamento = DB::transaction(function () use ($vendaId, $data): Pagamento {
                $venda = $this->vendaRepository->findOneForUpdate($vendaId);

                if ($venda->estado !== 'pendente') {
                    throw new PagamentoNegocioException(
                        'Só é possível registar pagamentos em vendas pendentes.'
                    );
                }

                $metodo = $this->pagamentoRepository->activeMetodo((int) $data['metodo_pagamento_id']);

                if (! $metodo) {
                    throw new PagamentoNegocioException(
                        'O método de pagamento não existe ou está inactivo.'
                    );
                }

                $valorRecebido = Money::toCents((string) $data['valor']);
                if ($valorRecebido <= 0) {
                    throw new PagamentoNegocioException('O valor do pagamento deve ser superior a zero.');
                }

                $total = Money::toCents((string) $venda->total);

                $recebido = $this->confirmedAmountInCents($venda->id);

                $valorEmDivida = $total - $recebido;

                if ($valorEmDivida <= 0) {
                    throw new PagamentoNegocioException(
                        'Não é possível registar pagamentos em vendas já pagas.'
                    );
                }

                if ($metodo->codigo === 'dinheiro') {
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

                $confirmado = $metodo->codigo === 'dinheiro';
                $pagamento = $this->pagamentoRepository->create([
                    'venda_id' => $venda->id,
                    'metodo_pagamento_id' => $metodo->id,
                    'codigo_pagamento' => 'PAG-'.Str::upper((string) Str::ulid()),
                    'valor' => Money::fromCents($valorAplicado),
                    'troco' => Money::fromCents($troco),
                    'valor_recebido' => Money::fromCents($valorRecebido),
                    'referencia' => $data['referencia'] ?? null, // TRX, MCE, TPA, DEP, CSH
                    'estado' => $confirmado ? 'confirmado' : 'pendente',
                    'observacoes' => $data['observacoes'] ?? null,
                    'registrado_por' => Auth::id(),
                    'confirmado_por' => $confirmado ? Auth::id() : null,
                    'confirmado_em' => $confirmado ? now() : null,
                ]);

                $pagamento = $this->pagamentoRepository->findOne($pagamento->id);
                app(AuditoriaServices::class)->record(
                    'Pagamentos',
                    'Criação de pagamento'.($confirmado ? ' (confirmado)' : ''),
                    $pagamento->id
                );
                if ($confirmado) {
                    app(AuditoriaServices::class)->record(
                        'Pagamentos',
                        'Confirmação de pagamento',
                        $pagamento->id
                    );

                    if ($recebido + $valorAplicado >= $total) {
                        $this->vendaServices->concluirVenda($venda->id);
                    }
                }

                return $pagamento;
            });
        } catch (PagamentoNegocioException $exception) {
            $this->recordRejectedAttempt($exception, $vendaId);
            throw $exception;
        }

        return $pagamento;
    }

    public function confirm(int $id): Pagamento
    {
        try {
            return DB::transaction(function () use ($id): Pagamento {
                $pagamento = $this->pagamentoRepository->findOne($id);
                $venda = $this->pagamentoRepository->findSaleForUpdate($pagamento->venda_id);
                $pagamento = $this->pagamentoRepository->findForUpdate($id);

                if ($venda->estado !== 'pendente') {
                    throw new PagamentoNegocioException(
                        'Só é possível confirmar pagamentos de vendas pendentes.'
                    );
                }

                if ($pagamento->estado !== 'pendente') {
                    throw new PagamentoNegocioException(
                        'Só é possível confirmar pagamentos que estejam pendentes.'
                    );
                }

                $recebido = $this->confirmedAmountInCents($venda->id);
                $total = Money::toCents((string) $venda->total);
                $valor = Money::toCents((string) $pagamento->valor);

                if ($valor > $total - $recebido) {
                    throw new PagamentoNegocioException(
                        'O pagamento não pode ser confirmado porque excede o valor ainda em dívida.'
                    );
                }

                $pagamento->estado = 'confirmado';
                $pagamento->confirmado_por = Auth::id();
                $pagamento->confirmado_em = now();
                $pagamento->save();

                $pagamento = $this->pagamentoRepository->findOne($pagamento->id);
                app(AuditoriaServices::class)->record('Pagamentos', 'Confirmação de pagamento', $pagamento->id);

                if ($recebido + $valor >= $total) {
                    $this->vendaServices->concluirVenda($venda->id);
                }

                return $pagamento;
            });
        } catch (PagamentoNegocioException $exception) {
            $this->recordRejectedAttempt($exception, $id);
            throw $exception;
        }
    }

    public function cancel(int $id): Pagamento
    {
        try {
            return DB::transaction(function () use ($id): Pagamento {
                $pagamento = $this->pagamentoRepository->findOne($id);
                $this->pagamentoRepository->findSaleForUpdate($pagamento->venda_id);
                $pagamento = $this->pagamentoRepository->findForUpdate($id);

                if ($pagamento->estado !== 'pendente') {
                    throw new PagamentoNegocioException(
                        'Só é possível cancelar pagamentos que estejam pendentes.'
                    );
                }

                $pagamento = $this->pagamentoRepository->updateStatus($pagamento, 'cancelado');
                $pagamento = $this->pagamentoRepository->findOne($pagamento->id);
                app(AuditoriaServices::class)->record('Pagamentos', 'Cancelamento de pagamento', $pagamento->id);

                return $pagamento;
            });
        } catch (PagamentoNegocioException $exception) {
            $this->recordRejectedAttempt($exception, $id);
            throw $exception;
        }
    }

    private function confirmedAmountInCents(int $vendaId): int
    {
        return $this->pagamentoRepository->confirmedForSale($vendaId)
            ->sum(fn (Pagamento $pagamento): int => Money::toCents((string) $pagamento->valor));
    }

    private function recordRejectedAttempt(PagamentoNegocioException $exception, int $entityId): void
    {
        app(AuditoriaServices::class)->record(
            'Pagamentos',
            'Tentativa de pagamento rejeitada: '.$exception->getMessage(),
            $entityId
        );
    }
}
