<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\UserServices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserAuthorizationCredentialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'gerente', 'caixa'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    public function test_caixa_is_created_without_credential(): void
    {
        $user = app(UserServices::class)->create($this->userData('caixa'));

        $this->assertNull($user->pin_caixa);
    }

    public function test_manager_and_admin_are_created_without_authorization_credentials(): void
    {
        $manager = app(UserServices::class)->create($this->userData('gerente'));
        $admin = app(UserServices::class)->create($this->userData('admin'));

        $this->assertNull($manager->pin_caixa);
        $this->assertNull($admin->pin_caixa);
    }

    public function test_promoting_cashiers_does_not_generate_credentials(): void
    {
        $manager = app(UserServices::class)->create($this->userData('caixa'));
        app(UserServices::class)->update($manager->id, ['role' => 'gerente']);
        $this->assertNull($manager->fresh()->pin_caixa);

        $admin = app(UserServices::class)->create($this->userData('caixa'));
        app(UserServices::class)->update($admin->id, ['role' => 'admin']);
        $this->assertNull($admin->fresh()->pin_caixa);
    }

    public function test_authorized_users_reaching_caixa_have_credentials_revoked(): void
    {
        $manager = app(UserServices::class)->create($this->userData('gerente'));
        app(UserServices::class)->emitAuthorizationCredential($manager->id);
        $oldManagerCredentialHash = $manager->fresh()->pin_caixa;

        app(UserServices::class)->update($manager->id, ['role' => 'caixa']);

        $this->assertNull($manager->fresh()->pin_caixa);
        $this->assertNotNull($oldManagerCredentialHash);
        $this->assertNotSame($oldManagerCredentialHash, $manager->fresh()->pin_caixa);

        $admin = app(UserServices::class)->create($this->userData('admin'));
        app(UserServices::class)->emitAuthorizationCredential($admin->id);
        app(UserServices::class)->update($admin->id, ['role' => 'caixa']);
        $this->assertNull($admin->fresh()->pin_caixa);
    }

    public function test_change_between_manager_and_admin_preserves_credential(): void
    {
        $user = app(UserServices::class)->create($this->userData('gerente'));
        $emitted = app(UserServices::class)->emitAuthorizationCredential($user->id);
        $credential = $user->fresh()->pin_caixa;

        app(UserServices::class)->update($user->id, ['role' => 'admin']);
        $this->assertSame($credential, $user->fresh()->pin_caixa);

        app(UserServices::class)->update($user->id, ['role' => 'gerente']);
        $this->assertSame($credential, $user->fresh()->pin_caixa);
        $this->assertTrue(Hash::check($emitted['credencial'], $credential));
    }

    public function test_revoked_manager_gets_a_new_credential_when_authorized_again(): void
    {
        $user = app(UserServices::class)->create($this->userData('gerente'));
        $oldEmission = app(UserServices::class)->emitAuthorizationCredential($user->id);
        $oldCredential = $user->fresh()->pin_caixa;

        app(UserServices::class)->update($user->id, ['role' => 'caixa']);
        $this->assertNull($user->fresh()->pin_caixa);

        app(UserServices::class)->update($user->id, ['role' => 'gerente']);
        $this->assertNull($user->fresh()->pin_caixa);

        $newEmission = app(UserServices::class)->emitAuthorizationCredential($user->id);
        $newCredential = $user->fresh()->pin_caixa;

        $this->assertNotSame($oldCredential, $newCredential);
        $this->assertTrue(Hash::check($newEmission['credencial'], $newCredential));
        $this->assertFalse(Hash::check($oldEmission['credencial'], $newCredential));
    }

    private function userData(string $role): array
    {
        static $sequence = 0;
        $sequence++;

        return [
            'name' => 'Utilizador '.$sequence,
            'email' => 'utilizador'.$sequence.'@example.com',
            'BI' => str_pad((string) $sequence, 7, '0', STR_PAD_LEFT).'LA'.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            'telefone' => (int) ('927'.$sequence.str_pad('', 5 - strlen((string) $sequence), '0')),
            'password' => 'senha-segura',
            'estado' => 'Activo',
            'role' => $role,
        ];
    }
}
