<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use OpenApi\Attributes as OA;   
class AuthController extends Controller
{
    #[OA\Post(
        path: "/api/v1.0/login",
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
                        new OA\Property(property: "user", type: "object"),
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
            )
        ]
        )]
    public function Login(LoginRequest $loginRequest) :JsonResponse
    {
        $credentials = $loginRequest->only(['email', 'password']);


        if (Auth::attempt($credentials)) {
            $user = auth::user();
            $token = $user->createToken('auth_token')->plainTextToken;
            return response()->json([
                'status' => true,
                'message' => 'Login realizado com sucesso',
                'user' => $user,
                'token' => $token
            ], 200);
        } else {
            return response()->json([
                'status' => false,
                'message' => 'Credenciais inválidas'
            ], 401);
        }
    }
        #[OA\Get(
        path: "/api/v1.0/me",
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
                    new OA\Property(property: "user", type: "object")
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
        if(!$user){
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado'
            ], 401);
        }
        return response()->json([
            'status' => true,
            'message' => 'Dados do utilizador autenticado',
            'user' => $user,
        ], 200);
    }

     #[OA\Post(
        path: "/api/logout",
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
    public function logout(Request $request) :JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        if(!$request->user()){
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado'
            ], 401);
        }
        return response()->json([
            'status' => true,
            'message' => 'Logout realizado com sucesso'
        ], 200);
    }
    #[OA\Post(
        path: "/api/refresh",
        summary: "Renovar token",
        security: [["bearerAuth" => []]],
        tags: ["Autenticação"],
        responses: [
            new OA\Response(response: 200,
             description: "Token renovado",
             content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "status", type: "boolean", example: true),
                    new OA\Property(property: "message", type: "string", example: "Token renovado com sucesso")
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
        if(!$user){
            return response()->json([
                'status' => false,
                'message' => 'Não autenticado'
            ], 401);
        }
        return response()->json([
            'status' => true,
            'message' => 'Token renovado com sucesso'
        ], 200);
    }
}
