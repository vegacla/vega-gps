<?php
namespace App\Service;

use App\Repository\SimRepository;

class SimService
{
    private SimRepository $repository;

    public function __construct()
    {
        $this->repository = new SimRepository();
    }

    public function getAllSims(): array
    {
        return $this->repository->all();
    }

    public function createSim(array $data): array
    {
        return $this->repository->create($data);
    }

    public function updateSim($id, array $data): array
    {
        return $this->repository->update($id, $data);
    }

    public function deleteSim($id): void
    {
        $this->repository->delete($id);
    }
} 