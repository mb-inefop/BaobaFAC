<?php

use App\Http\Controllers\auditoriaController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\FacturaItensController;
use App\Http\Controllers\FacturasController;
use App\Http\Controllers\MetodoPagamentoController;
use App\Http\Controllers\PagamentoController;
use App\Http\Controllers\ProdutosController;
use App\Http\Controllers\RelatoriosController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\StockMovimentController;
use App\Http\Controllers\UnidadeMedidaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendaItensController;
use App\Http\Controllers\VendasController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/recuperar-senha', [AuthController::class, 'recuperarSenha']);
    Route::post('/redefinir-senha', [AuthController::class, 'redefinirSenha']);

    Route::middleware('auth:sanctum')->group(function () {

        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);

        Route::get('/auditoria', [auditoriaController::class, 'index'])->middleware('role:admin|gerente');
        Route::get('/auditoria/{id}', [auditoriaController::class, 'show'])->middleware('role:admin|gerente');
        Route::get('/auditoria/modulo/{modulo}', [auditoriaController::class, 'porModulo'])->middleware('role:admin|gerente');
        Route::get('/auditoria/entidade/{entidade}/{id}', [auditoriaController::class, 'porEntidade'])->middleware('role:admin|gerente');
        Route::get('/auditoria/utilizador/{id}', [auditoriaController::class, 'porUtilizador'])->middleware('role:admin|gerente');

        Route::post('/empresa', [EmpresaController::class, 'store'])->middleware('role:admin');
        Route::get('/empresa/{id}', [EmpresaController::class, 'show'])->middleware('role:admin');
        Route::put('/empresa/{id}', [EmpresaController::class, 'update'])->middleware('role:admin');
        Route::delete('/users/{id}', [UserController::class, 'destroy'])->middleware('role:admin');

        // rotas autoriazadas apenas para Admins e Gerentes

        // Rotas protegidas para usuários autenticados
        Route::get('/users', [UserController::class, 'index'])->middleware('role:admin');
        Route::get('/users/{id}', [UserController::class, 'show'])->middleware('role:admin');
        Route::post('/users', [UserController::class, 'store'])->middleware('role:admin');
        Route::put('/users/{id}', [UserController::class, 'update'])->middleware('role:admin');
        Route::patch('/users/{id}', [UserController::class, 'update'])->middleware('role:admin');
        Route::post('/users/{user}/authorization-credential/qr-code', [UserController::class, 'authorizationCredentialQrCode'])->middleware('role:admin|gerente');

        // Rotas de categorias.
        Route::get('/categorias', [CategoriaController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::get('/categorias/{categoria}', [CategoriaController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::post('/categorias', [CategoriaController::class, 'store'])->middleware('role:admin');
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update'])->middleware('role:admin');
        Route::patch('/categorias/{categoria}', [CategoriaController::class, 'update'])->middleware('role:admin');
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy'])->middleware('role:admin');

        // Compatibilidade com o caminho singular anteriormente publicado.
        Route::get('/categoria', [CategoriaController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::get('/categoria/{categoria}', [CategoriaController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::post('/categoria', [CategoriaController::class, 'store'])->middleware('role:admin');
        Route::put('/categoria/{categoria}', [CategoriaController::class, 'update'])->middleware('role:admin');
        Route::patch('/categoria/{categoria}', [CategoriaController::class, 'update'])->middleware('role:admin');
        Route::delete('/categoria/{categoria}', [CategoriaController::class, 'destroy'])->middleware('role:admin');

        // Rotas de produtos.
        Route::get('/produtos', [ProdutosController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::get('/produtos/{produto}', [ProdutosController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::post('/produtos', [ProdutosController::class, 'store'])->middleware('role:admin');
        Route::put('/produtos/{produto}', [ProdutosController::class, 'update'])->middleware('role:admin');
        Route::patch('/produtos/{produto}', [ProdutosController::class, 'update'])->middleware('role:admin');
        Route::delete('/produtos/{produto}', [ProdutosController::class, 'destroy'])->middleware('role:admin');

        // Rotas de stocks.
        Route::get('/stocks', [StockController::class, 'index'])->middleware('role:admin|gerente');
        Route::get('/stocks/{stock}', [StockController::class, 'show'])->middleware('role:admin|gerente');
        Route::post('/stocks', [StockController::class, 'store'])->middleware('role:admin');
        Route::put('/stocks/{stock}', [StockController::class, 'update'])->middleware('role:admin');
        Route::patch('/stocks/{stock}', [StockController::class, 'update'])->middleware('role:admin');
        Route::delete('/stocks/{stock}', [StockController::class, 'destroy'])->middleware('role:admin');

        // Movimentos são imutáveis; correcções devem ser registadas como um novo movimento.
        Route::get('/stock-moviments', [StockMovimentController::class, 'index'])->middleware('role:admin|gerente');
        Route::get('/stock-moviments/{stockMoviment}', [StockMovimentController::class, 'show'])->middleware('role:admin|gerente');
        Route::post('/stock-moviments', [StockMovimentController::class, 'store'])->middleware('role:admin');

        // Rotas de clientes.
        Route::get('/clientes', [ClienteController::class, 'index'])->middleware('role:admin|gerente');
        Route::get('/clientes/{cliente}', [ClienteController::class, 'show'])->middleware('role:admin|gerente');
        Route::post('/clientes', [ClienteController::class, 'store'])->middleware('role:admin|gerente');
        Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->middleware('role:admin|gerente');
        Route::patch('/clientes/{cliente}', [ClienteController::class, 'update'])->middleware('role:admin|gerente');
        Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->middleware('role:admin');

        // Rotas de unidades de medida.
        Route::get('/unidades-medidas', [UnidadeMedidaController::class, 'index'])->middleware('role:admin');
        Route::get('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'show'])->middleware('role:admin');
        Route::post('/unidades-medidas', [UnidadeMedidaController::class, 'store'])->middleware('role:admin');
        Route::put('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'update'])->middleware('role:admin');
        Route::patch('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'update'])->middleware('role:admin');
        Route::delete('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'destroy'])->middleware('role:admin');

        // Rotas de vendas
        Route::get('/vendas', [VendasController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::get('/vendas/{id}', [VendasController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::post('/vendas', [VendasController::class, 'store'])->middleware('role:admin|gerente|caixa');
        Route::post('/vendas/{id}/concluir', [VendasController::class, 'concluir'])->middleware('role:admin|gerente|caixa');
        Route::put('/vendas/{id}', [VendasController::class, 'update'])->middleware('role:admin|gerente|caixa');
        Route::delete('/vendas/{id}', [VendasController::class, 'destroy'])->middleware('role:admin|gerente|caixa');

        // Rotas de itens de venda.
        Route::get('/venda-itens', [VendaItensController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::get('/venda-itens/{id}', [VendaItensController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::post('/venda-itens', [VendaItensController::class, 'store'])->middleware('role:admin|gerente|caixa');
        Route::put('/venda-itens/{id}', [VendaItensController::class, 'update'])->middleware('role:admin|gerente|caixa');
        Route::patch('/venda-itens/{id}', [VendaItensController::class, 'update'])->middleware('role:admin|gerente|caixa');
        Route::delete('/venda-itens/{id}', [VendaItensController::class, 'destroy'])
            ->middleware(['role:admin|gerente|caixa', 'throttle:10,1']);

        Route::get('/metodos-pagamento', [MetodoPagamentoController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::post('/metodos-pagamento', [MetodoPagamentoController::class, 'store'])->middleware('role:admin');
        Route::get('/metodos-pagamento/{metodo}', [MetodoPagamentoController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::put('/metodos-pagamento/{metodo}', [MetodoPagamentoController::class, 'update'])->middleware('role:admin');
        Route::patch('/metodos-pagamento/{metodo}', [MetodoPagamentoController::class, 'update'])->middleware('role:admin');

        Route::get('/pagamentos', [PagamentoController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::post('/vendas/{venda}/pagamentos', [PagamentoController::class, 'store'])->middleware('role:admin|gerente|caixa');
        Route::get('/pagamentos/{pagamento}', [PagamentoController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::post('/pagamentos/{pagamento}/confirmar', [PagamentoController::class, 'confirm'])->middleware('role:admin|gerente|caixa');
        Route::post('/pagamentos/{pagamento}/cancelar', [PagamentoController::class, 'cancel'])->middleware('role:admin|gerente|caixa');
        Route::get('/vendas/{venda}/pagamentos', [PagamentoController::class, 'forSale'])->middleware('role:admin|gerente|caixa');
        Route::get('/vendas/{venda}/situacao-financeira', [PagamentoController::class, 'financialSituation'])->middleware('role:admin|gerente|caixa');
        // Facturas e itens emitidos são imutáveis.
        Route::post('/facturas', [FacturasController::class, 'store'])->middleware('role:admin|gerente|caixa');
        Route::get('/facturas', [FacturasController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::get('/facturas/{factura}', [FacturasController::class, 'show'])->middleware('role:admin|gerente|caixa');
        Route::get('/facturas/{factura}/itens', [FacturaItensController::class, 'index'])->middleware('role:admin|gerente|caixa');
        Route::get('/facturas/{factura}/pdf', [FacturasController::class, 'pdf'])->middleware('role:admin|gerente|caixa');

        Route::prefix('relatorios')->group(function () {
            Route::get('/dashboard', [RelatoriosController::class, 'dashboard'])->middleware('role:admin|gerente');
            Route::get('/vendas', [RelatoriosController::class, 'vendas'])->middleware('role:admin|gerente');
            Route::get('/pagamentos', [RelatoriosController::class, 'pagamentos'])->middleware('role:admin|gerente');
            Route::get('/produtos', [RelatoriosController::class, 'produtos'])->middleware('role:admin|gerente');
            Route::get('/stock', [RelatoriosController::class, 'stock'])->middleware('role:admin|gerente');
            Route::get('/clientes', [RelatoriosController::class, 'clientes'])->middleware('role:admin|gerente');
            Route::get('/facturas', [RelatoriosController::class, 'facturas'])->middleware('role:admin|gerente');
            Route::get('/{tipo}/pdf', [RelatoriosController::class, 'pdf'])->middleware('role:admin|gerente');
        });

    });
});
