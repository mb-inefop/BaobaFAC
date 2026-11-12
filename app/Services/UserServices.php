<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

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
        return $this->userRepository->findOne($id);
    }

    public function create(array $userRequest): User
    {
        return DB::transaction(function () use ($userRequest) {
            $role = $userRequest['role'];
            unset($userRequest['role']);
            $user = $this->userRepository->create($userRequest);

            $user->assignRole($role);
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

            $updatedUser = $this->userRepository->update($user, $userRequest);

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
