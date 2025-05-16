<?php
namespace App\Controller\Api;

use App\Service\CategoryService;
use Mix\Vega\Context;

class Categories
{
    private CategoryService $service;

    public function __construct()
    {
        $this->service = new CategoryService();
    }

    public function index(Context $ctx)
    {
        $rows = $this->service->getAllCategories();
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
            $category = $this->service->createCategory($data);
            $ctx->JSON(201, [
                'code' => 0,
                'message' => 'created',
                'data' => $category
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al crear categoria: ' . $e->getMessage()
            ]);
        }
    }

    public function update(Context $ctx)
    {
        $id = $ctx->param('id');
        $data = json_decode($ctx->request->getBody()->getContents(), true);
        try {
            $category = $this->service->updateCategory($id, $data);
            $ctx->JSON(200, [
                'code' => 0,
                'message' => 'updated',
                'data' => $category
            ]);
        } catch (\Exception $e) {
            $ctx->JSON(500, [
                'code' => 1,
                'message' => 'Error al actualizar categoria: ' . $e->getMessage()
            ]);
        }
    }

    public function delete(Context $ctx)
    {
        $id = $ctx->param('id');
        $this->service->deleteCategory($id);
        $ctx->JSON(200, [
            'code' => 0,
            'message' => 'deleted'
        ]);
    }
} 