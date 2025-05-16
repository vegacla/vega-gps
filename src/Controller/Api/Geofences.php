<?php
namespace App\Controller\Api;

use App\Service\GeofenceService;
use Mix\Vega\Context;

class Geofences
{
    private GeofenceService $service;

    public function __construct()
    {
        $this->service = new GeofenceService();
    }

    public function index(Context $ctx)
    {
        $rows = $this->service->getAllGeofences();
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
            $geofence = $this->service->createGeofence($data);
            $ctx->JSON(201, [
                'code' => 0,
                'message' => 'created',
                'data' => $geofence
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al crear geofence: ' . $e->getMessage()
            ]);
        }
    }

    public function update(Context $ctx)
    {
        $id = $ctx->param('id');
        $data = json_decode($ctx->request->getBody()->getContents(), true);
        try {
            $geofence = $this->service->updateGeofence($id, $data);
            $ctx->JSON(200, [
                'code' => 0,
                'message' => 'updated',
                'data' => $geofence
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al actualizar geofence: ' . $e->getMessage()
            ]);
        }
    }

    public function delete(Context $ctx)
    {
        $id = $ctx->param('id');
        $this->service->deleteGeofence($id);
        $ctx->JSON(200, [
            'code' => 0,
            'message' => 'deleted'
        ]);
    }
} 