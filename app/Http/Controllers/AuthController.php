<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Jobs\EnviarEmailRecuperacaoSenha;
use App\Mail\RecuperSenhaMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;
use OpenApi\Attributes\JsonContent;
use OpenApi\Attributes\Post;
use OpenApi\Attributes\Property;
use OpenApi\Attributes\RequestBody;
use OpenApi\Attributes\Response;
use PhpParser\Node\Expr\New_;
use Symfony\Component\Mime\Header\PathHeader;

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

    #[OA\Post(
        path: "/api/v1/recuperar-senha",
        summary: "Solicitar recuperação de palavra-passe",
        tags: ["Autenticação"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "user@example.com")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Resposta uniforme, exista ou não uma conta para o email",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Se o email estiver cadastrado, enviaremos instruções para redefinir a palavra-passe.")
                    ]
                )
            ),
            new OA\Response(response: 422, description: "Email ausente ou inválido")
        ]
    )]

    public function recuperarSenha(Request $request)
    {
        // 1. Validar o email recebido
        $request->validate([
            'email' => 'required|email',
        ]);

        // 2. Procurar o utilizador
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Email não encontrado.',
            ], 404);
        }

        // 3. Gerar um token aleatório
        $token = Str::random(64);

        // 4. Guardar o hash do token e a sua validade
        DB::table('password_reset_tokens')->updateOrInsert(
            ['user_id' => $user->id],
            [
                'email' => $user->email,
                'token' => Hash::make($token),
                'expires_at' => now()->addMinutes(15),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
        $name = $user->name;
        $link = [
            'url' => 'http://127.0.0.1:8000/api/v1/redefinir-senha',
            'token' => $token,
        ];
        EnviarEmailRecuperacaoSenha::dispatch(
            $name,
            $link
        );
        ;

        // 5. Devolver o token apenas para testes locais
        return response()->json([
            'status' => true,
            'message' => 'foi enviado email com o link e o token para redefinires a tua senha',
            'token' => $token,
        ], 200);
    }

    #[OA\Post(
        path: '/api/v1/redefinir-senha',
        summary: 'Redefinir a senha do usuário',
        description: 'Redefine a senha usando o token enviado ao email. A senha deve ter no mínimo 8 caracteres e ser confirmada em password_confirmation.',
        tags: ["Autenticação"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "token", "password", "password_confirmation"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "user@example.com"),
                    new OA\Property(property: "token", type: "string", example: "token_de_redefinicao"),
                    new OA\Property(property: "password", type: "string", format: "password", minLength: 8, example: "MinhaSenha@123"),
                    new OA\Property(property: "password_confirmation", type: "string", format: "password", example: "MinhaSenha@123")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Senha redefinida com sucesso.",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Senha redefinida com sucesso.")
                    ]
                )
            ),
            new OA\Response(
                response: 400,
                description: "Email sem conta ou token inexistente, inválido ou expirado.",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Token inválido ou expirado.")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Dados ausentes ou inválidos. A senha deve ter no mínimo 8 caracteres e password_confirmation deve corresponder a password.",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "The password field confirmation does not match."),
                        new OA\Property(property: "errors", type: "object")
                    ]
                )
            )
        ]
    )]

    public function redefinirSenha(Request $request)
    {
        // 1. Validar os dados recebidos
        $request->validate([
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        // 2. Procurar o utilizador
        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Pedido de recuperação inválido.',
            ], 400);
        }

        // 3. Procurar o registo de recuperação
        $recuperacao = DB::table('password_reset_tokens')
            ->where('user_id', $user->id)
            ->first();

        // 4. Verificar se o token existe, não expirou e corresponde
        if (
            !$recuperacao ||
            now()->greaterThanOrEqualTo($recuperacao->expires_at) ||
            !Hash::check($request->token, $recuperacao->token)
        ) {
            return response()->json([
                'status' => false,
                'message' => 'Token inválido ou expirado.',
            ], 400);
        }

        // 5. Actualizar a senha e eliminar o token
        DB::transaction(function () use ($user, $request) {
            $user->password = Hash::make($request->password);
            $user->save();

            DB::table('password_reset_tokens')
                ->where('user_id', $user->id)
                ->delete();
        });

        // 6. Devolver a resposta de sucesso
        return response()->json([
            'status' => true,
            'message' => 'Senha redefinida com sucesso.',
        ], 200);
    }



    #[OA\Get(
        path: "/api/v1/me",
        summary: "Dados do utilizador autenticado",
        security: [["bearerAuth" => []]],
        tags: ["Autenticação"],
        responses: [
            new OA\Response(
                response: 200,
                description: "Dados do utilizador autenticado",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Dados do utilizador autenticado"),
                        new OA\Property(property: "user", ref: '#/components/schemas/User')
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Não autenticado",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Não autenticado")
                    ]
                )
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
            'role' => $user->getRoleNames(),
        ], 200);
    }

    #[OA\Post(
        path: "/api/v1/logout",
        summary: "Terminar sessão",
        security: [["bearerAuth" => []]],
        tags: ["Autenticação"],
        responses: [
            new OA\Response(
                response: 200,
                description: "Sessão terminada",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Logout realizado com sucesso")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Não autenticado",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Não autenticado")
                    ]
                )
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
            new OA\Response(
                response: 200,
                description: "Token renovado",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Token renovado com sucesso"),
                        new OA\Property(property: "token", type: "string", example: "novo_token_de_autenticacao")
                    ]
                )
            ),
            new OA\Response(
                response: 401,
                description: "Não autenticado",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "boolean", example: false),
                        new OA\Property(property: "message", type: "string", example: "Não autenticado")
                    ]
                )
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