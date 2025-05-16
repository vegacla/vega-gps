<?php
namespace App\Service;

use App\Repository\GeofenceRepository;

class GeofenceService
{
    private GeofenceRepository $repository;

    public function __construct()
    {
        $this->repository = new GeofenceRepository();
    }

    public function getAllGeofences(): array
    {
        return $this->repository->all();
    }

    public function createGeofence(array $data): array
    {
        return $this->repository->create($data);
    }

    public function updateGeofence($id, array $data): array
    {
        return $this->repository->update($id, $data);
    }

    public function deleteGeofence($id): void
    {
        $this->repository->delete($id);
    }
} 