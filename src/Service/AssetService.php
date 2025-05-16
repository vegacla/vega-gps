<?php
namespace App\Service;

use App\Repository\AssetRepository;

class AssetService
{
    private AssetRepository $repository;

    public function __construct()
    {
        $this->repository = new AssetRepository();
    }

    public function getAllAssets(): array
    {
        return $this->repository->all();
    }

    public function createAsset(array $data): array
    {
        return $this->repository->create($data);
    }

    public function updateAsset($id, array $data): array
    {
        return $this->repository->update($id, $data);
    }

    public function deleteAsset($id): void
    {
        $this->repository->delete($id);
    }
} 