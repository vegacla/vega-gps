<?php
namespace App\Protocol;
use App\Service\GeoService;
use App\Security\AssetValidator;
use Exception;

abstract class BaseProtocolHandler
{
    protected function save(array $data): void
    {
        // Enviar los datos GPS a TrackingChannel para procesamiento en lotes
        \App\Tracking\TrackingChannel::push($data);
        logger('ProtocolHandler')->info("GPS data pushed to TrackingChannel: " . json_encode($data));
    }

    protected function processData(array $parsedData, string $imei): bool
    {
        try{
            // Validar el dispositivo
            $validator = AssetValidator::validate($imei);
            if (!$validator['is_valid']) {
                throw new Exception("Invalid asset: {$validator['message']}");
            }
            $assetId = $validator['asset_id'];

            // Verificar si el dispositivo está dentro de una geocerca
            $currentLocationId = GeoService::getGeofenceByCoordinate([
                $parsedData['latitude'],
                $parsedData['longitude']
            ]);

            $trackingData = [
                "asset_id" => $assetId,
                "current_location_id" => $currentLocationId,
                "previous_location_id" =>  $validator['last_geofence_id'],
                "latitude" => $parsedData['latitude'],
                "longitude" => $parsedData['longitude'],
                "track_time" => date('Y-m-d H:i:s', strtotime("now")),
                "battery_percentage" => $parsedData['battery_percentage'],
                
            ];
            $this->save($trackingData);
        }catch (Exception $e) {
            logger('ProtocolHandler')->error("Error processing data: {$e->getMessage()}");
            return false;
        }
        return true;
    }
}