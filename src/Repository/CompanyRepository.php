<?php
namespace App\Repository;
use App\Container\RDS;

class CompanyRepository
{
    public function all(): array
    {
        $redis = RDS::instance();
        
        // Si no hay elementos, devolver array vacío
        $companyIds = $redis->hKeys('companies');
        if (empty($companyIds)) {
            return [];
        }
        
        // Usar pipeline para obtener todas las companies en una sola operación
        $pipeline = $redis->pipeline();
        foreach ($companyIds as $id) {
            $pipeline->hGet('companies', $id);
        }
        $results = $pipeline->exec();
        
        // Deserializar los resultados
        $companies = [];
        foreach ($results as $companyJson) {
            if ($companyJson) {
                $companies[] = json_decode($companyJson, true);
            }
        }
        
        return $companies;
    }

    public function create(array $data): array
    {
        $db = \App\Container\DB::instance();
        $id = $db->insert('companies', $data)->lastInsertId();
        $company = $db->table('companies')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('companies', $id, json_encode($company));
        $redis->exec();
        
        return $company;
    }

    public function update($id, array $data): array
    {
        $db = \App\Container\DB::instance();
        $db->table('companies')->where('id = ?', $id)->updates($data);
        $company = $db->table('companies')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('companies', $id, json_encode($company));
        $redis->exec();

        return $company;
    }

    public function delete($id): void
    {
        $db = \App\Container\DB::instance();
        $db->table('companies')->where('id = ?', $id)->delete();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hDel('companies', $id);
        $redis->exec();
    }
} 