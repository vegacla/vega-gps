<?php

namespace App\Repository;
use App\Container\RDS;

class DeviceRepository
{
    /**
     * Obtiene todos los dispositivos desde Redis (precargados por TrackServer)
     * @return array
     */
    public function all(): array
    {
        $redis = RDS::instance();
        
        // Si no hay elementos, devolver array vacío
        $deviceIds = $redis->hKeys('devices');
        if (empty($deviceIds)) {
            return [];
        }
        
        // Usar pipeline para obtener todos los devices en una sola operación
        $pipeline = $redis->pipeline();
        foreach ($deviceIds as $id) {
            $pipeline->hGet('devices', $id);
        }
        $results = $pipeline->exec();
        
        // Deserializar los resultados
        $devices = [];
        foreach ($results as $deviceJson) {
            if ($deviceJson) {
                $devices[] = json_decode($deviceJson, true);
            }
        }
        
        return $devices;
    }

    public function create(array $data): array
    {
        $db = \App\Container\DB::instance();
        $id = $db->insert('devices', $data)->lastInsertId();
        $device = $db->table('devices')->where('id = ?', $id)->first();
        
        // Actualizar en una sola transacción 
        $redis = RDS::instance();
        $redis->multi();
        $redis->hSet('devices', $id, json_encode($device));
        if (!empty($device['number'])) {
            $redis->sAdd('valid_imeis', $device['number']);
            $redis->hSet('device_number_map', $device['number'], $id);
        }
        $redis->exec();
        
        return $device;
    }

    public function update($id, array $data): array
    {
        $db = \App\Container\DB::instance();
        
        // Obtener número anterior para actualizar índices
        $redis = RDS::instance();
        $oldDeviceJson = $redis->hGet('devices', $id);
        $oldDevice = $oldDeviceJson ? json_decode($oldDeviceJson, true) : null;
        
        $newDevice = [
            'number' => $data['number'],
            'name' => $data['name'],
            'model' => $data['model'],
            'company_id' => $data['company_id'],
            'enabled' => $data['enabled'],
        ];
        $db->table('devices')->where('id = ?', $id)->updates($newDevice);
        $device = $db->table('devices')->where('id = ?', $id)->first();
        
        // Actualizar Redis en una sola transacción
        $redis->multi();
        $redis->hSet('devices', $id, json_encode($device));
        
        // Actualizar índices si cambió el número
        if ($oldDevice && $oldDevice['number'] !== $device['number']) {
            $redis->sRem('valid_imeis', $oldDevice['number']);
            $redis->hDel('device_number_map', $oldDevice['number']);
            
            if (!empty($device['number'])) {
                $redis->sAdd('valid_imeis', $device['number']);
                $redis->hSet('device_number_map', $device['number'], $id);
            }
        } else if (!empty($device['number'])) {
            $redis->sAdd('valid_imeis', $device['number']);
            $redis->hSet('device_number_map', $device['number'], $id);
        }
        $redis->exec();

        return $device;
    }

    public function delete($id): void
    {
        $db = \App\Container\DB::instance();
        
        // Obtener dispositivo antes de eliminarlo para limpiar índices
        $redis = RDS::instance();
        $oldDeviceJson = $redis->hGet('devices', $id);
        $oldDevice = $oldDeviceJson ? json_decode($oldDeviceJson, true) : null;
        
        $db->table('devices')->where('id = ?', $id)->delete();
        
        // Eliminar de Redis en una transacción
        $redis->multi();
        $redis->hDel('devices', $id);
        
        // Limpiar índices asociados
        if ($oldDevice && !empty($oldDevice['number'])) {
            $redis->sRem('valid_imeis', $oldDevice['number']);
            $redis->hDel('device_number_map', $oldDevice['number']);
        }
        $redis->exec();
    }
}
