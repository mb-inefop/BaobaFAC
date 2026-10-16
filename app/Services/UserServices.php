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
    ){}

    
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
        return DB::transaction(fn () => $this->userRepository->create($userRequest));
    }

    public function update(int $id, array $userRequest): User
    {
        return DB::transaction(function () use ($id, $userRequest): User {
            $user = $this->userRepository->findOne($id);

            return $this->userRepository->update($user, $userRequest);
        });
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $user = $this->userRepository->findOne($id);

            return $this->userRepository->delete($user);
        });
    }
}