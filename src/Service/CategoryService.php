<?php
namespace App\Service;

use App\Repository\CategoryRepository;

class CategoryService
{
    private CategoryRepository $repository;

    public function __construct()
    {
        $this->repository = new CategoryRepository();
    }

    public function getAllCategories(): array
    {
        return $this->repository->all();
    }

    public function createCategory(array $data): array
    {
        return $this->repository->create($data);
    }

    public function updateCategory($id, array $data): array
    {
        return $this->repository->update($id, $data);
    }

    public function deleteCategory($id): void
    {
        $this->repository->delete($id);
    }
} 