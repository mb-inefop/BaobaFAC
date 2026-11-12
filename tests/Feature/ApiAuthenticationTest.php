<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ApiAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_routes_require_authentication(): void
    {
        $routes = [
            ['GET', '/api/v1/me'],
            ['POST', '/api/v1/logout'],
            ['POST', '/api/v1/refresh'],
            ['GET', '/api/v1/users'],
            ['GET', '/api/v1/users/1'],
            ['POST', '/api/v1/users'],
            ['PUT', '/api/v1/users/1'],
            ['PATCH', '/api/v1/users/1'],
            ['DELETE', '/api/v1/users/1'],
            ['GET', '/api/v1/categorias'],
            ['GET', '/api/v1/categoria'],
            ['POST', '/api/v1/categorias'],
            ['PUT', '/api/v1/categorias/1'],
            ['PATCH', '/api/v1/categorias/1'],
            ['DELETE', '/api/v1/categorias/1'],
            ['GET', '/api/v1/produtos'],
            ['POST', '/api/v1/produtos'],
            ['PUT', '/api/v1/produtos/1'],
            ['PATCH', '/api/v1/produtos/1'],
            ['DELETE', '/api/v1/produtos/1'],
            ['GET', '/api/v1/clientes'],
            ['POST', '/api/v1/clientes'],
            ['PUT', '/api/v1/clientes/1'],
            ['PATCH', '/api/v1/clientes/1'],
            ['DELETE', '/api/v1/clientes/1'],
            ['GET', '/api/v1/stocks'],
            ['POST', '/api/v1/stocks'],
            ['PUT', '/api/v1/stocks/1'],
            ['PATCH', '/api/v1/stocks/1'],
            ['DELETE', '/api/v1/stocks/1'],
            ['GET', '/api/v1/unidades-medidas'],
            ['POST', '/api/v1/unidades-medidas'],
            ['PUT', '/api/v1/unidades-medidas/1'],
            ['PATCH', '/api/v1/unidades-medidas/1'],
            ['DELETE', '/api/v1/unidades-medidas/1'],
            ['GET', '/api/v1/relatorios/dashboard'],
            ['GET', '/api/v1/relatorios/vendas'],
            ['GET', '/api/v1/relatorios/pagamentos'],
            ['GET', '/api/v1/relatorios/produtos'],
            ['GET', '/api/v1/relatorios/stock'],
            ['GET', '/api/v1/relatorios/clientes'],
            ['GET', '/api/v1/relatorios/facturas'],
        ];

        foreach ($routes as [$method, $uri]) {
            $this->json($method, $uri)->assertUnauthorized();
        }
    }

    public function test_login_refresh_and_logout_manage_sanctum_tokens(): void
    {
        $password = 'senha-segura';
        User::create([
            'name' => 'Utilizador de teste',
            'email' => 'teste@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => $password,
        ]);

        $this->postJson('/api/v1/login', [
            'email' => 'teste@example.com',
            'password' => 'senha-incorreta',
        ])->assertUnauthorized();

        $login = $this->postJson('/api/v1/login', [
            'email' => 'teste@example.com',
            'password' => $password,
        ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $oldToken = $login->json('token');
        Auth::forgetGuards();

        $this->withToken($oldToken)->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('user.email', 'teste@example.com');

        Auth::forgetGuards();
        $refresh = $this->withToken($oldToken)->postJson('/api/v1/refresh')
            ->assertOk()
            ->assertJsonPath('status', true);

        $newToken = $refresh->json('token');
        $this->assertNotSame($oldToken, $newToken);
        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $oldToken),
        ]);

        Auth::forgetGuards();
        $this->withToken($newToken)->postJson('/api/v1/logout')
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $newToken),
        ]);
    }

    public function test_password_recovery_sends_email_without_revealing_unknown_emails(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Utilizador de teste',
            'email' => 'teste@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);

        $knownEmailResponse = $this->postJson('/api/v1/recuperar-senha', [
            'email' => $user->email,
        ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $unknownEmailResponse = $this->postJson('/api/v1/recuperar-senha', [
            'email' => 'desconhecido@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertSame($knownEmailResponse->json(), $unknownEmailResponse->json());
        $this->assertArrayNotHasKey('token', $knownEmailResponse->json());
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_recovery_resets_password_and_revokes_access_tokens(): void
    {
        Notification::fake();

        $user = User::create([
            'name' => 'Utilizador de teste',
            'email' => 'teste@example.com',
            'BI' => '0092772LA010',
            'telefone' => '927727277',
            'password' => 'senha-segura',
        ]);
        $accessToken = $user->createToken('auth_token')->plainTextToken;
        $resetToken = null;

        $this->postJson('/api/v1/recuperar-senha', ['email' => $user->email])->assertOk();

        Notification::assertSentTo(
            $user,
            ResetPassword::class,
            function (ResetPassword $notification) use (&$resetToken): bool {
                $resetToken = $notification->token;

                return true;
            }
        );

        $this->postJson('/api/v1/redefinir-senha', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'nova-senha-segura',
            'password_confirmation' => 'nova-senha-segura',
        ])
            ->assertOk()
            ->assertJsonPath('status', true);

        $this->assertTrue(password_verify('nova-senha-segura', $user->fresh()->password));
        $this->assertDatabaseMissing('personal_access_tokens', [
            'token' => hash('sha256', $accessToken),
        ]);

        $this->postJson('/api/v1/redefinir-senha', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'outra-senha-segura',
            'password_confirmation' => 'outra-senha-segura',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('status', false)
            ->assertJsonPath('message', 'O link de recuperação é inválido ou expirou.');
    }
}
