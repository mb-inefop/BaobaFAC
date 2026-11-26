<?php

namespace App\Repositories;

use App\Models\User;

class UserRepository
{
     public function getAll()
    {
        return User::orderByDesc('id')->get();
    }

    public function findOne(int $id)
    {
        return User::findOrFail($id);
    }
    public function create(array $request)
    {
        return User::create($request);
    }
    public function update(User $user, array $userRequest): User
    {
        $user->update($userRequest);

        return $user->refresh();
    }

    public function delete(User $user): bool
    {
        return (bool) $user->delete();
    }

    public function getAuthorizationCredentialCandidates()
    {
        return User::query()
            ->whereIn('estado', ['Activo'])
            ->whereNotNull('pin_caixa')
            ->with('roles')
            ->get();
    }

}