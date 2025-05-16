<?php
namespace App\Repository;
use App\Container\RDS;

class CategoryRepository
{
    public function all(): array
    {
        $redis = RDS::instance();
        
        // Si no hay elementos, devolver array vacío
        $categoryIds = $redis->hKeys('categories');
        if (empty($categoryIds)) {
            return [];
        }
        
        // Usar pipeline para obtener todas las categorías en una sola operación
        $pipeline = $redis->pipeline();
        foreach ($categoryIds as $id) {
            $pipeline->hGet('categories', $id);
        }
        $results = $pipeline->exec();
        
        // Deserializar los resultados
        $categories = [];
        foreach ($results as $categoryJson) {
            if ($categoryJson) {
                $categories[] = json_decode($categoryJson, true);
            }
        }
        
        return $categories;
    }

    public function create(array $data): array
    {
        $db = \App\Container\DB::instance();
        $id = $db->insert('categories', $data)->lastInsertId();
        $category = $db->table('categories')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('categories', $id, json_encode($category));
        $redis->exec();
        
        return $category;
    }

    public function update($id, array $data): array
    {
        $db = \App\Container\DB::instance();
        $db->table('categories')->where('id = ?', $id)->updates($data);
        $category = $db->table('categories')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('categories', $id, json_encode($category));
        $redis->exec();

        return $category;
    }

    public function delete($id): void
    {
        $db = \App\Container\DB::instance();
        $db->table('categories')->where('id = ?', $id)->delete();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hDel('categories', $id);
        $redis->exec();
    }
} 