<?php

namespace App\Services;

use App\Exceptions\Business\FacturaJaEmitidaException;
use App\Exceptions\Business\vendaNaoConcluidaException;
use App\Exceptions\Business\VendaSemItensException;
use App\Models\Factura;
use App\Repositories\EmpresaRepository;
use App\Repositories\FacturaRepository;
use App\Repositories\PagamentoRepository;
use App\Repositories\VendaRepository;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FacturaServices
{
    public function __construct(
        private FacturaRepository $facturaRepository,
        private VendaRepository $vendaRepository,
        private EmpresaRepository $empresaRepository,
        private FacturaItemServices $facturaItemServices,
        private PagamentoRepository $pagamentoRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->facturaRepository->getAll();
    }

    public function findOne(string $reference): Factura
    {
        return $this->facturaRepository->findByReference($reference);
    }

    public function getItens(string $reference): Collection
    {
        $factura = $this->facturaRepository->findByReference($reference);

        return $factura->itens;
    }

    public function cancelDraftForSale(int $vendaId): void
    {
        DB::transaction(function () use ($vendaId): void {
            $factura = $this->facturaRepository->findForSaleForUpdate($vendaId);

            if (! $factura || $factura->estado === 'cancelada') {
                return;
            }

            if ($factura->estado !== 'rascunho') {
                throw ValidationException::withMessages([
                    'factura' => 'Uma factura emitida não pode ser cancelada juntamente com a venda.',
                ]);
            }

            $this->facturaRepository->updateStatus($factura, 'cancelada');
            app(AuditoriaServices::class)->record(
                'Facturas',
                'Cancelamento de factura em rascunho por cancelamento da venda',
                $factura->id
            );
        });
    }

    public function create(int $vendaId): Factura
    {
        return DB::transaction(function () use ($vendaId): Factura {
            $venda = $this->vendaRepository->findOneForUpdate($vendaId);
            if ($venda->estado !== 'concluida') {
                throw new vendaNaoConcluidaException(
                    'A venda deve estar concluída após o pagamento integral antes de emitir uma factura.'
                );
            }

            if ($this->facturaRepository->findForSale($venda->id)) {
                throw new FacturaJaEmitidaException(
                    'Esta venda já possui uma factura emitida.'
                );
            }

            $venda->load(['itens.produto', 'cliente']);

            if ($venda->itens->isEmpty()) {
                throw new VendaSemItensException(
                    'Não é possível emitir uma factura para uma venda sem itens.'
                );
            }

            $paidAmount = $this->pagamentoRepository->confirmedForSale($venda->id)
                ->sum(fn ($payment): int => Money::toCents((string) $payment->valor));
            $saleTotal = Money::toCents((string) $venda->total);

            if ($paidAmount !== $saleTotal) {
                throw new vendaNaoConcluidaException(
                    'A factura só pode ser emitida após a confirmação integral do pagamento.'
                );
            }

            $empresa = $this->empresaRepository->getEmpresaPrincipal();

            if (
                blank($empresa->nome)
                || blank($empresa->nif)
                || blank($empresa->endereco)
            ) {
                throw ValidationException::withMessages([
                    'empresa' => 'Configure o nome, o NIF e o endereço da empresa antes de emitir facturas.',
                ]);
            }

            $cliente = $venda->cliente;
            $factura = $this->facturaRepository->create([
                'venda_id' => $venda->id,
                'codigo_factura' => 'FAC-'.Str::upper((string) Str::uuid()),
                'data_emissao' => now(),
                'empresa_nome' => $empresa->nome,
                'empresa_nif' => $empresa->nif,
                'empresa_endereco' => $empresa->endereco,
                'empresa_email' => $empresa->email,
                'empresa_telefone' => $empresa->telefone,
                'cliente_id' => $venda->cliente_id,
                'cliente_nome' => $cliente?->nome,
                'cliente_nif' => $cliente?->nif,
                'cliente_endereco' => $cliente?->{'Localização'},
                'subtotal' => $venda->subtotal,
                'desconto_total' => $venda->desconto_total,
                'total_iva' => $venda->total_iva,
                'total' => $venda->total,
                'estado' => 'emitida',
            ]);

            $this->facturaItemServices->create($venda->itens, $factura);

            $factura = $this->facturaRepository->findOne($factura->id);
            app(AuditoriaServices::class)->record('Facturas', 'Emissão de factura', $factura->id);

            return $factura;
        });
    }

    public function gerarPdf(string $reference, bool $download = false): Response
    {
        $factura = $this->facturaRepository->findByReference($reference);
        $venda = $factura->venda;
        $pagamentos = $venda->pagamentos()->where('estado', 'confirmado')->get();
        $totalPago = $pagamentos->sum('valor');
        $pdf = Pdf::loadView('facturas.pdf', ['factura' => $factura, 'pagamentos' => $pagamentos, 'totalPago' => $totalPago])
            ->setPaper('a4');
        $filename = $factura->codigo_factura.'.pdf';

        return $download
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
