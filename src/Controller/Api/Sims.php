<?php
namespace App\Controller\Api;

use App\Service\SimService;
use Mix\Vega\Context;

class Sims
{
    private SimService $service;

    public function __construct()
    {
        $this->service = new SimService();
    }

    public function index(Context $ctx)
    {
        $rows = $this->service->getAllSims();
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
            $sim = $this->service->createSim($data);
            $ctx->JSON(201, [
                'code' => 0,
                'message' => 'created',
                'data' => $sim
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al crear sim: ' . $e->getMessage()
            ]);
        }
    }

    public function update(Context $ctx)
    {
        $id = $ctx->param('id');
        $data = json_decode($ctx->request->getBody()->getContents(), true);
        try {
            $sim = $this->service->updateSim($id, $data);
            $ctx->JSON(200, [
                'code' => 0,
                'message' => 'updated',
                'data' => $sim
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al actualizar sim: ' . $e->getMessage()
            ]);
        }
    }

    public function delete(Context $ctx)
    {
        $id = $ctx->param('id');
        $this->service->deleteSim($id);
        $ctx->JSON(200, [
            'code' => 0,
            'message' => 'deleted'
        ]);
    }
} 