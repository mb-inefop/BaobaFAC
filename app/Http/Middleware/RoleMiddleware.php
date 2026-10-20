<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$role
    ): Response {
        $user = $request->user();

        // 1. Verificar autenticação
        if (! $user) {
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado.',
            ], 401);
        }

        // 2. Verificar autorização por perfil
        if (! in_array($user->role, $role, true)) {
            return response()->json([
                'status' => false,
                'message' => 'Não tens permissão para executar esta operação.',
            ], 403);
        }

        // 3. Permitir que o pedido continue
        return $next($request);
    }
}
