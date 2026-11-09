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

    public function create(int $vendaId): Factura
    {
        return DB::transaction(function () use ($vendaId): Factura {
            $venda = $this->vendaRepository->findOneForUpdate($vendaId);
            if ($venda->estado !== 'concluida') {
                throw new vendaNaoConcluidaException(
                    'A venda deve estar concluída antes de emitir uma factura.'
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
            $totalPago = $venda->pagamentos()
                ->where('estado', 'confirmado')
                ->sum('valor');

            $valorEmDivida = $venda->total - $totalPago;

            if ($valorEmDivida > 0) {
                throw new ValidationException(
                    "Não é possível emitir uma factura. A venda ainda possui um valor em dívida."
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
                'codigo_factura' => 'FAC-' . Str::upper((string) Str::uuid()),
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

            return $this->facturaRepository->findOne($factura->id);
        });
    }

    public function gerarPdf(string $reference, bool $download = false): Response
    {
        $factura = $this->facturaRepository->findByReference($reference);
        $pdf = Pdf::loadView('facturas.pdf', ['factura' => $factura])
            ->setPaper('a4');
        $filename = $factura->codigo_factura . '.pdf';

        return $download
            ? $pdf->download($filename)
            : $pdf->stream($filename);
    }
}
