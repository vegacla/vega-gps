<?php
namespace App\Repository;
use App\Container\RDS;

class SimRepository
{
    public function all(): array
    {
        $redis = RDS::instance();
        
        // Si no hay elementos, devolver array vacío
        $simIds = $redis->hKeys('sims');
        if (empty($simIds)) {
            return [];
        }
        
        // Usar pipeline para obtener todas las SIMs en una sola operación
        $pipeline = $redis->pipeline();
        foreach ($simIds as $id) {
            $pipeline->hGet('sims', $id);
        }
        $results = $pipeline->exec();
        
        // Deserializar los resultados
        $sims = [];
        foreach ($results as $simJson) {
            if ($simJson) {
                $sims[] = json_decode($simJson, true);
            }
        }
        
        return $sims;
    }

    public function create(array $data): array
    {
        $db = \App\Container\DB::instance();
        $id = $db->insert('sims', $data)->lastInsertId();
        $sim = $db->table('sims')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('sims', $id, json_encode($sim));
        $redis->exec();
        
        return $sim;
    }

    public function update($id, array $data): array
    {
        $db = \App\Container\DB::instance();
        $db->table('sims')->where('id = ?', $id)->updates($data);
        $sim = $db->table('sims')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('sims', $id, json_encode($sim));
        $redis->exec();

        return $sim;
    }

    public function delete($id): void
    {
        $db = \App\Container\DB::instance();
        $db->table('sims')->where('id = ?', $id)->delete();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hDel('sims', $id);
        $redis->exec();
    }
} 