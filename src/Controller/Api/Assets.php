<?php
namespace App\Controller\Api;

use App\Service\AssetService;
use Mix\Vega\Context;

class Assets
{
    private AssetService $service;

    public function __construct()
    {
        $this->service = new AssetService();
    }

    public function index(Context $ctx)
    {
        $rows = $this->service->getAllAssets();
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
            $asset = $this->service->createAsset($data);
            $ctx->JSON(201, [
                'code' => 0,
                'message' => 'created',
                'data' => $asset
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al crear activo: ' . $e->getMessage()
            ]);
        }
    }

    public function update(Context $ctx)
    {
        $id = $ctx->param('id');
        $data = json_decode($ctx->request->getBody()->getContents(), true);
        try {
            $asset = $this->service->updateAsset($id, $data);
            $ctx->JSON(200, [
                'code' => 0,
                'message' => 'updated',
                'data' => $asset
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al actualizar activo: ' . $e->getMessage()
            ]);
        }
    }

    public function delete(Context $ctx)
    {
        $id = $ctx->param('id');
        $this->service->deleteAsset($id);
        $ctx->JSON(200, [
            'code' => 0,
            'message' => 'deleted'
        ]);
    }
} 