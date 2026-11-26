<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UserServices
{
    public function __construct(
        private UserRepository $userRepository
    ) {}

    public function getAll(): Collection
    {
        return $this->userRepository->getAll();
    }

    public function findOne(int $id): User
    {

        return  $this->userRepository->findOne($id);
    }

    public function create(array $userRequest): User
    {
        return DB::transaction(function () use ($userRequest) {
            $role = $userRequest['role'];
            unset($userRequest['role']);
            unset($userRequest['pin_caixa']);
            $user = $this->userRepository->create($userRequest);

            $user->assignRole($role);
            $this->syncAuthorizationCredential($user);
            app(AuditoriaServices::class)->record('Utilizadores', 'Criação de utilizador', $user->id);
            app(AuditoriaServices::class)->record(
                'Utilizadores',
                "Atribuição de permissões: {$role}",
                $user->id
            );

            return $user;

        });
    }

    public function update(int $id, array $userRequest): User
    {
        return DB::transaction(function () use ($id, $userRequest): User {
            $user = $this->userRepository->findOne($id);
            $roleChanged = isset($userRequest['role'])
                && $user->getRoleNames()->all() !== [$userRequest['role']];
            $newRole = $userRequest['role'] ?? null;

            if (isset($userRequest['role'])) {
                $user->syncRoles([$userRequest['role']]);
            }

            $deactivated = isset($userRequest['estado'])
                && $userRequest['estado'] === 'Inactivo'
                && $user->estado !== 'Inactivo';
            unset($userRequest['role']);
            unset($userRequest['pin_caixa']);

            $updatedUser = $this->userRepository->update($user, $userRequest);
            $this->syncAuthorizationCredential($updatedUser);

            if ($userRequest !== []) {
                app(AuditoriaServices::class)->record(
                    'Utilizadores',
                    $deactivated ? 'Desactivação de utilizador' : 'Actualização de utilizador',
                    $updatedUser->id
                );
            }

            if ($roleChanged) {
                app(AuditoriaServices::class)->record(
                    'Utilizadores',
                    "Alteração de permissões: {$newRole}",
                    $updatedUser->id
                );
            }

            return $updatedUser;
        });
    }

    public function emitAuthorizationCredential(int $id): array
    {
        return DB::transaction(function () use ($id): array {
            $user = $this->userRepository->findOne($id);
            $this->assertAuthorizedCredentialUser($user);

            $credential = $this->generateCredential();
            $this->userRepository->update($user, ['pin_caixa' => Hash::make($credential)]);

            app(AuditoriaServices::class)->record(
                'Utilizadores',
                'Emissão ou regeneração da credencial de autorização',
                $user->id
            );

            return [
                'user' => $user->fresh(),
                'credencial' => $credential,
            ];
        });
    }

    private function generateCredential(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public function validateAuthorizationCredential(string $credential): ?User
    {
        if (trim($credential) === '') {
            return null;
        }

        foreach ($this->userRepository->getAuthorizationCredentialCandidates() as $user) {
            if (! $user->hasAnyRole(['admin', 'gerente'])) {
                continue;
            }

            if (Hash::check($credential, (string) $user->pin_caixa)) {
                return $user;
            }
        }

        return null;
    }

    private function syncAuthorizationCredential(User $user): void
    {
        if (
            $user->estado !== 'Activo'
            || ! $user->hasAnyRole(['admin', 'gerente'])
        ) {
            if ($user->pin_caixa) {
                $this->userRepository->update($user, ['pin_caixa' => null]);
            }

            return;
        }
    }

    private function assertAuthorizedCredentialUser(User $user): void
    {
        if (! $user->hasAnyRole(['admin', 'gerente'])) {
            throw ValidationException::withMessages([
                'credencial' => 'A credencial só pode ser atribuída a administradores ou gerentes.',
            ]);
        }

        if ($user->estado !== 'Activo') {
            throw ValidationException::withMessages([
                'credencial' => 'A credencial pertence a um utilizador inactivo.',
            ]);
        }
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $user = $this->userRepository->findOne($id);

            app(AuditoriaServices::class)->record(
                'Utilizadores',
                'Desactivação de utilizador',
                $user->id
            );

            return $this->userRepository->delete($user);
        });
    }
}
