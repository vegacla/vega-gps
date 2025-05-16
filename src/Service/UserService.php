<?php
namespace App\Service;

use App\Repository\UserRepository;

class UserService
{
    private UserRepository $repository;

    public function __construct()
    {
        $this->repository = new UserRepository();
    }

    public function getAllUsers(): array
    {
        return $this->repository->all();
    }

    public function createUser(array $data): array
    {
        return $this->repository->create($data);
    }

    public function updateUser($id, array $data): array
    {
        return $this->repository->update($id, $data);
    }

    public function deleteUser($id): void
    {
        $this->repository->delete($id);
    }
} 