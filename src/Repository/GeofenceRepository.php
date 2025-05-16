<?php
namespace App\Repository;
use App\Container\RDS;

class GeofenceRepository
{
    public function all(): array
    {
        $redis = RDS::instance();
        // Obtener los miembros ordenados (nombres:ids)
        $sortedItems = $redis->zRange('sorted:geofences', 0, -1);
        
        if (empty($sortedItems)) {
            return [];
        }
        
        // Usar pipeline para obtener todos los geofences en una sola operación
        $pipeline = $redis->pipeline();
        foreach ($sortedItems as $item) {
            $parts = explode(':', $item);
            $id = end($parts);
            $pipeline->hGet('geofences', $id);
        }
        $results = $pipeline->exec();
        
        // Deserializar los resultados
        $geofences = [];
        foreach ($results as $geofenceJson) {
            if ($geofenceJson) {
                $geofences[] = json_decode($geofenceJson, true);
            }
        }
        
        return $geofences;
    }

    public function create(array $data): array
    {
        $db = \App\Container\DB::instance();
        $id = $db->insert('geofences', $data)->lastInsertId();
        $geofence = $db->table('geofences')->where('id = ?', $id)->first();
        
        $redis = RDS::instance();
        // Actualizar en una sola transacción
        $redis->multi();
        $redis->hSet('geofences', $id, json_encode($geofence));
        $redis->zAdd('sorted:geofences', 0, $geofence['name'] . ':' . $id);
        $redis->exec();
        
        return $geofence;
    }

    public function update($id, array $data): array
    {
        $db = \App\Container\DB::instance();
        $db->table('geofences')->where('id = ?', $id)->updates($data);
        $geofence = $db->table('geofences')->where('id = ?', $id)->first();
        
        $redis = RDS::instance();
        // Si cambia el nombre, actualizar el sorted set
        $oldJson = $redis->hGet('geofences', $id);
        if ($oldJson) {
            $oldGeofence = json_decode($oldJson, true);
            // Si cambió el nombre, remover la entrada antigua del sorted set
            if ($oldGeofence['name'] !== $geofence['name']) {
                $redis->zRem('sorted:geofences', $oldGeofence['name'] . ':' . $id);
            }
        }
        
        // Actualizar en una sola transacción
        $redis->multi();
        $redis->hSet('geofences', $id, json_encode($geofence));
        $redis->zAdd('sorted:geofences', 0, $geofence['name'] . ':' . $id);
        $redis->exec();

        return $geofence;
    }

    public function delete($id): void
    {
        $db = \App\Container\DB::instance();
        
        // Obtener el geofence antes de borrarlo para eliminar entrada del sorted set
        $redis = RDS::instance();
        $oldJson = $redis->hGet('geofences', $id);
        
        $db->table('geofences')->where('id = ?', $id)->delete();
        
        if ($oldJson) {
            $oldGeofence = json_decode($oldJson, true);
            // Borrar de ambas estructuras en una transacción
            $redis->multi();
            $redis->hDel('geofences', $id);
            $redis->zRem('sorted:geofences', $oldGeofence['name'] . ':' . $id);
            $redis->exec();
        }
    }
} 