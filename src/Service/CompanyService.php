<?php
namespace App\Service;

use App\Repository\CompanyRepository;

class CompanyService
{
    private CompanyRepository $repository;

    public function __construct()
    {
        $this->repository = new CompanyRepository();
    }

    public function getAllCompanies(): array
    {
        return $this->repository->all();
    }

    public function createCompany(array $data): array
    {
        return $this->repository->create($data);
    }

    public function updateCompany($id, array $data): array
    {
        return $this->repository->update($id, $data);
    }

    public function deleteCompany($id): void
    {
        $this->repository->delete($id);
    }
} 