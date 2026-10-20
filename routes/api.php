<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\EmpresaController;
use App\Http\Controllers\ProdutosController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UnidadeMedidaController;
use App\Http\Controllers\UserController;
use App\Models\Empresa;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/refresh', [AuthController::class, 'refresh']);

        //rotas autoriazadas apenas para Admins
           Route::middleware('role:Admin')->group(function () { 
            Route::post('/empresa', [EmpresaController::class, 'store' ]);
            Route::get('/empresa/{id}',[EmpresaController::class, 'show']);
            Route::put('/empresa/{id}',[EmpresaController::class, 'update']);
            Route::delete('/users/{id}', [UserController::class, 'destroy']);
    
  });
        //rotas autoriazadas apenas para Admins e Gerentes
       
       // Rotas protegidas para usuários autenticados
        Route::get('/users', [UserController::class, 'index']); 
        Route::get('/users/{id}', [UserController::class, 'show']);
        Route::post('/users', [UserController::class, 'store']);
        Route::put('/users/{id}', [UserController::class, 'update']);
        Route::patch('/users/{id}', [UserController::class, 'update']);
        
        // Rotas de categorias.
        Route::get('/categorias', [CategoriaController::class, 'index']);
        Route::get('/categorias/{categoria}', [CategoriaController::class, 'show']);
        Route::post('/categorias', [CategoriaController::class, 'store']);
        Route::put('/categorias/{categoria}', [CategoriaController::class, 'update']);
        Route::patch('/categorias/{categoria}', [CategoriaController::class, 'update']);
        Route::delete('/categorias/{categoria}', [CategoriaController::class, 'destroy']);

        // Compatibilidade com o caminho singular anteriormente publicado.
        Route::get('/categoria', [CategoriaController::class, 'index']);
        Route::get('/categoria/{categoria}', [CategoriaController::class, 'show']);
        Route::post('/categoria', [CategoriaController::class, 'store']);
        Route::put('/categoria/{categoria}', [CategoriaController::class, 'update']);
        Route::patch('/categoria/{categoria}', [CategoriaController::class, 'update']);
        Route::delete('/categoria/{categoria}', [CategoriaController::class, 'destroy']);

        // Rotas de produtos.
        Route::get('/produtos', [ProdutosController::class, 'index']);
        Route::get('/produtos/{produto}', [ProdutosController::class, 'show']);
        Route::post('/produtos', [ProdutosController::class, 'store']);
        Route::put('/produtos/{produto}', [ProdutosController::class, 'update']);
        Route::patch('/produtos/{produto}', [ProdutosController::class, 'update']);
        Route::delete('/produtos/{produto}', [ProdutosController::class, 'destroy']);

        // Rotas de clientes.
        Route::get('/clientes', [ClienteController::class, 'index']);
        Route::get('/clientes/{cliente}', [ClienteController::class, 'show']);
        Route::post('/clientes', [ClienteController::class, 'store']);
        Route::put('/clientes/{cliente}', [ClienteController::class, 'update']);
        Route::patch('/clientes/{cliente}', [ClienteController::class, 'update']);
        Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy']);

        // Rotas de unidades de medida.
        Route::get('/unidades-medidas', [UnidadeMedidaController::class, 'index']);
        Route::get('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'show']);
        Route::post('/unidades-medidas', [UnidadeMedidaController::class, 'store']);
        Route::put('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'update']);
        Route::patch('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'update']);
        Route::delete('/unidades-medidas/{unidadeMedida}', [UnidadeMedidaController::class, 'destroy']);
        });
  


  });
