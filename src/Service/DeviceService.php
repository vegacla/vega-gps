<?php

namespace App\Service;

use App\Repository\DeviceRepository;

class DeviceService
{
    private DeviceRepository $repository;

    public function __construct()
    {
        $this->repository = new DeviceRepository();
    }

    /**
     * Devuelve todos los dispositivos
     * @return array
     */
    public function getAllDevices(): array
    {
        return $this->repository->all();
    }

    public function createDevice(array $data): array
    {
        return $this->repository->create($data);
    }

    public function updateDevice($id, array $data): array
    {
        return $this->repository->update($id, $data);
    }

    public function deleteDevice($id): void
    {
        $this->repository->delete($id);
    }
}
