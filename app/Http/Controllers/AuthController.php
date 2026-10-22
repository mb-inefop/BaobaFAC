<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: "/api/v1/login",
        summary: "Login de usuário",
        tags: ["Autenticação"],
        description: "Realiza o login do usuário e retorna um token de autenticação",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", example: "user@example.com"),
                    new OA\Property(property: "password", type: "string", example: "senha123")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Login realizado com sucesso",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Login realizado com sucesso"),
                        new OA\Property(property: "user", ref: '#/components/schemas/User'),
                        new OA\Property(property: "token", type: "string", example: "token_de_autenticacao")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Credenciais inválidas",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Credenciais inválidas")
                    ]
                )
            ),
            new OA\Response(response: 422, description: "Dados inválidos")
        ]
    )]
    public function login(LoginRequest $loginRequest): JsonResponse
    {
        $credentials = $loginRequest->only(['email', 'password']);

        if (Auth::attempt($credentials)) {
            /** @var User $user */
            $user = Auth::user();
            $user->forceFill(['ultimo_login' => now()])->save();
            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'status' => true,
                'message' => 'Login realizado com sucesso',
                'user' => $user->fresh(),
                'token' => $token,
            ], 200);
        }

        return response()->json([
            'status' => false,
            'message' => 'Credenciais inválidas',
        ], 401);
    }

    #[OA\Get(
        path: "/api/v1/me",
        summary: "Dados do utilizador autenticado",
        security: [["bearerAuth" => []]],
        tags: ["Autenticação"],
        responses: [
            new OA\Response(response: 200,
             description: "Dados do utilizador autenticado",
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string", example: "Dados do utilizador autenticado"),
                    new OA\Property(property: "user", ref: '#/components/schemas/User')
                ])
            ),
            new OA\Response(response: 401,
             description: "Não autenticado",
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: false),
                    new OA\Property(property: "message", type: "string", example: "Não autenticado")
                ])
            )
        ]
    )]
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado',
            ], 401);
        }

        return response()->json([
            'status' => true,
            'message' => 'Dados do utilizador autenticado',
            'user' => $user,
            'role' =>$user->getRoleNames(),
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/logout",
        summary: "Terminar sessão",
        security: [["bearerAuth" => []]],
        tags: ["Autenticação"],
        responses: [
            new OA\Response(response: 200,
             description: "Sessão terminada",
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string", example: "Logout realizado com sucesso")
                ])
            ),
            new OA\Response(response: 401,
             description: "Não autenticado",
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: false),
                    new OA\Property(property: "message", type: "string", example: "Não autenticado")
                ])
            )
        ]
    )]
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado',
            ], 401);
        }

        $this->deleteCurrentAccessToken($request, $user);

        return response()->json([
            'status' => true,
            'message' => 'Logout realizado com sucesso',
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/refresh",
        summary: "Renovar token",
        security: [["bearerAuth" => []]],
        tags: ["Autenticação"],
        responses: [
            new OA\Response(response: 200,
             description: "Token renovado",
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string", example: "Token renovado com sucesso"),
                    new OA\Property(property: "token", type: "string", example: "novo_token_de_autenticacao")
                ])
            ),
            new OA\Response(response: 401,
             description: "Não autenticado",
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: false),
                    new OA\Property(property: "message", type: "string", example: "Não autenticado")
                ])
            )
        ]
    )]
    public function refresh(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado',
            ], 401);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        $this->deleteCurrentAccessToken($request, $user);

        return response()->json([
            'status' => true,
            'message' => 'Token renovado com sucesso',
            'token' => $token,
        ], 200);
    }

    private function deleteCurrentAccessToken(Request $request, User $user): void
    {
        $currentAccessToken = $user->currentAccessToken();

        if ($currentAccessToken instanceof PersonalAccessToken) {
            $currentAccessToken->delete();
            return;
        }

        $bearerToken = $request->bearerToken();
        if (!$bearerToken) {
            return;
        }

        $accessToken = PersonalAccessToken::findToken($bearerToken);
        if ($accessToken && $accessToken->tokenable instanceof User && $accessToken->tokenable->is($user)) {
            $accessToken->delete();
        }
    }
}
