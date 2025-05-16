<?php
namespace App\Controller\Api;

use App\Service\DeviceService;
use Mix\Vega\Context;

class Devices
{
    private DeviceService $service;

    public function __construct()
    {
        $this->service = new DeviceService();
    }

    public function index(Context $ctx)
    {
        $rows = $this->service->getAllDevices();
        $ctx->JSON(200, [
            'code' => 0,
            'message' => 'ok',
            'data' => $rows
        ]);
    }

    public function store(Context $ctx)
    {
        $data = json_decode($ctx->request->getBody()->getContents(), true);
        try {
            $device = $this->service->createDevice($data);
            $ctx->JSON(201, [
                'code' => 0,
                'message' => 'created',
                'data' => $device
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al crear dispositivo: ' . $e->getMessage()
            ]);
        }
    }

    public function update(Context $ctx)
    {
        $id = $ctx->param('id');
        $data = json_decode($ctx->request->getBody()->getContents(), true);
        try {
            $device = $this->service->updateDevice($id, $data);
            $ctx->JSON(200, [
                'code' => 0,
                'message' => 'updated',
                'data' => $device
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al actualizar dispositivo: ' . $e->getMessage()
            ]);
        }
    }

    public function delete(Context $ctx)
    {
        $id = $ctx->param('id');
        $this->service->deleteDevice($id);
        $ctx->JSON(200, [
            'code' => 0,
            'message' => 'deleted'
        ]);
    }
}