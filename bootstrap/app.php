<?php

use App\Exceptions\Business\FacturaJaEmitidaException;
use App\Exceptions\Business\FacturaNaoEncontradaException;
use App\Exceptions\Business\PagamentoNegocioException;
use App\Exceptions\Business\ProdutoIndisponivelException;
use App\Exceptions\Business\ProdutoNaoEncontradoException;
use App\Exceptions\Business\StockInsuficienteException;
use App\Exceptions\Business\VendaJaConcluidaException;
use App\Exceptions\Business\vendaNaoConcluidaException;
use App\Exceptions\Business\VendaSemItensException;
use App\Exceptions\Business\vendaNãoEncontradaException;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use League\CommonMark\Extension\SmartPunct\ReplaceUnpairedQuotesListener;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn($request, $exception) => $request->is('api/*')
                || $request->expectsJson()
        );

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'O recurso solicitado não foi encontrado.',
                ], 404);
            }
        });

        $exceptions->render(function (
            FacturaNaoEncontradaException $exception,
            Request $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => $exception->getMessage(),
                ], 404);
            }
        });


        $exceptions->render(function (
            UnauthorizedException $exception,
            Request $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Não tens autorização para executar esta operação.',
                ], 403);
            }
        });

        $exceptions->render(function (
            ProdutoNaoEncontradoException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 404);
        });

        $exceptions->render(function (
            StockInsuficienteException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 422);
        });
        $exceptions->render(function (
            ProdutoIndisponivelException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 422);
        });

        $exceptions->render(function (
            vendaNãoEncontradaException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 404);
        });

        $exceptions->render(function (
            VendaSemItensException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 422);
        });

        $exceptions->render(function (
            VendaJaConcluidaException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 422);
        });
        $exceptions->render(function (
            vendaNaoConcluidaException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage()
            ], 422);
        });

        $exceptions->render(function (
            FacturaJaEmitidaException $e,
            Request $request
        ) {
            return response()->json([
                'status' => false,
                'message' => $e->getMessage(),
            ], 409);
        });

        $exceptions->render(function (
            PagamentoNegocioException $exception,
            Request $request
        ) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status' => false,
                    'message' => $exception->getMessage(),
                ], 422);
            }
        });
    })->create();
