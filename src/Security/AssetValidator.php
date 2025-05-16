<?php
namespace App\Security;

use App\Container\RDS;

class AssetValidator
{
    public static function validate(string $imei): array
    {
        try{
            $deviceId = RDS::instance()->hGet('device_number_map', $imei);
            if (!$deviceId) {
                return ['is_valid' => false, 'message' => 'IMEI not found'];
            }
            $assetId = RDS::instance()->hGet('device_asset_map', $deviceId);
            if (!$assetId) {
                return ['is_valid' => false, 'message' => 'Device not associated with an asset'];
            }
            $lastgeofenceId = RDS::instance()->hGet('asset_geofence_map', $assetId);
            if (!$lastgeofenceId) $lastgeofenceId = 1; // Default geofence ID
            
            return ['is_valid' => true, 'asset_id' => $assetId, 'last_geofence_id' => $lastgeofenceId];
        }catch (\Throwable $ex) {
            logger('H02')->error("Error handling H02 payload: {$ex->getMessage()}");
            throw $ex;
        }
    }
}
