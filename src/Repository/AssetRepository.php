<?php
namespace App\Repository;
use App\Container\RDS;

class AssetRepository
{
    public function all(): array
    {
        $redis = RDS::instance();
        
        // Si no hay elementos, devolver array vacío
        $assetIds = $redis->hKeys('assets');
        if (empty($assetIds)) {
            return [];
        }
        
        // Usar pipeline para obtener todos los assets en una sola operación
        $pipeline = $redis->pipeline();
        foreach ($assetIds as $id) {
            $pipeline->hGet('assets', $id);
        }
        $results = $pipeline->exec();
        
        // Deserializar los resultados
        $assets = [];
        foreach ($results as $assetJson) {
            if ($assetJson) {
                $assets[] = json_decode($assetJson, true);
            }
        }
        
        return $assets;
    }

    public function create(array $data): array
    {
        $db = \App\Container\DB::instance();
        $id = $db->insert('assets', $data)->lastInsertId();
        $asset = $db->table('assets')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('assets', $id, json_encode($asset));
        // Si tiene last_geofence_id, actualizar el mapa
        if (isset($asset['last_geofence_id'])) {
            $redis->hSet('asset_geofence_map', $id, $asset['last_geofence_id']);
        }
        $redis->exec();
        
        return $asset;
    }

    public function update($id, array $data): array
    {
        $db = \App\Container\DB::instance();
        $db->table('assets')->where('id = ?', $id)->updates($data);
        $asset = $db->table('assets')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('assets', $id, json_encode($asset));
        // Si tiene last_geofence_id, actualizar el mapa
        if (isset($asset['last_geofence_id'])) {
            $redis->hSet('asset_geofence_map', $id, $asset['last_geofence_id']);
        }
        $redis->exec();

        return $asset;
    }

    public function delete($id): void
    {
        $db = \App\Container\DB::instance();
        $db->table('assets')->where('id = ?', $id)->delete();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hDel('assets', $id);
        $redis->hDel('asset_geofence_map', $id);
        $redis->exec();
    }
} 