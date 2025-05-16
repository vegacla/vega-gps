<?php
namespace App\Repository;
use App\Container\RDS;

class UserRepository
{
    public function all(): array
    {
        $redis = RDS::instance();
        
        // Si no hay elementos, devolver array vacío
        $userIds = $redis->hKeys('users');
        if (empty($userIds)) {
            return [];
        }
        
        // Usar pipeline para obtener todos los usuarios en una sola operación
        $pipeline = $redis->pipeline();
        foreach ($userIds as $id) {
            $pipeline->hGet('users', $id);
        }
        $results = $pipeline->exec();
        
        // Deserializar los resultados
        $users = [];
        foreach ($results as $userJson) {
            if ($userJson) {
                $users[] = json_decode($userJson, true);
            }
        }
        
        return $users;
    }

    public function create(array $data): array
    {
        $db = \App\Container\DB::instance();
        
        // Hashear la contraseña si existe
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 10]);
        }
        
        $id = $db->insert('users', $data)->lastInsertId();
        $user = $db->table('users')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('users', $id, json_encode($user));
        $redis->exec();
        
        return $user;
    }

    public function update($id, array $data): array
    {
        $db = \App\Container\DB::instance();
        
        // Hashear la contraseña si existe
        if (isset($data['password'])) {
            $data['password'] = password_hash($data['password'], PASSWORD_BCRYPT, ['cost' => 10]);
        }
        
        $db->table('users')->where('id = ?', $id)->updates($data);
        $user = $db->table('users')->where('id = ?', $id)->first();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('users', $id, json_encode($user));
        $redis->exec();

        return $user;
    }

    public function delete($id): void
    {
        $db = \App\Container\DB::instance();
        $db->table('users')->where('id = ?', $id)->delete();
        
        // Usar transacción para actualizar Redis
        $redis = RDS::instance();
        $redis->multi();
        $redis->hDel('users', $id);
        $redis->exec();
    }
} 