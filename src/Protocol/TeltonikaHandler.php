<?php
namespace App\Protocol;
use App\Protocol\ProtocolHandler;
use App\Tracking\ConnectionContext;
use App\Security\IMEIValidator;
use App\Security\AssetValidator;
use App\Service\GeoService;
use Exception;

class TeltonikaHandler extends BaseProtocolHandler implements ProtocolHandler
{
    private $imei;
    private $context;

    public function __construct(ConnectionContext $context) {
        $this->context = $context;
    }

    /**
     * Maneja el payload Teltonika.
     *
     * @param string $payload El payload recibido.
     * @param int $fd El descriptor de archivo del socket.
     * @return string Respuesta a enviar al cliente.
     * @throws Exception Si el IMEI no es válido.
     */
    public function handle(string $payload, int $fd): string
    {
        try{
            if($this->context->teltonikaStates['WAITING_IMEI']){
                $this->imei = $this->extractIMEI($payload);
                // Imei validation
                if (!IMEIValidator::isValid($this->imei)) {
                    throw new Exception("Invalid IMEI");
                }
                $this->context->imeiValidated = true;
                $this->context->teltonikaStates['WAITING_IMEI'] = false;
                $this->context->teltonikaStates['WAITING_JSON'] = true;
                return pack('C', 0x01); // ACK
            }
            if($this->context->teltonikaStates['WAITING_JSON']){
                $parsedData = $this->handleJson($payload);
                $imei = $parsedData['imei'];
                if($this->processData($parsedData, $imei)){
                    $this->context->assetAssociated = true;
                }
                /*
                // Asset device validation
                $validator = AssetValidator::validate($this->imei);
                if (!$validator['is_valid']) {
                    throw new Exception("Invalid asset: {$validator['message']}");
                }
                $assetId = $validator['asset_id'];
                $this->context->assetAssociated = true;

                // check if the asset is inside a geofence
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
                */
                $this->context->teltonikaStates['WAITING_JSON'] = false;
                //$this->save($trackingData);
                return pack('C', 0x01); // ACK
                $this->context->teltonikaStates['WAITING_IMEI'] = true;
            }
            $this->context->done = true;
        } catch (Exception $ex) {
            logger('Teltonika')->error("Error handling Teltonika payload: {$ex->getMessage()}");
        }
        return "";
    }

    /**
     * Extrae el IMEI del payload Teltonika.
     *
     * @param string $payload El payload recibido.
     * @return string|null El IMEI extraído o null si no es válido.
     */    
    protected function extractIMEI(string $payload): ?string
    {
        // Convertir el payload a una cadena UTF-8, eliminar caracteres no numéricos y recortar espacios
        $imeiString = preg_replace('/[^0-9]/', '', trim($payload));
        return strlen($imeiString) === 15 ? $imeiString : null;
    }

    protected function handleJson(string $payload): array
    {
        $jsonData = json_decode($payload, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('[Teltonika] Invalid JSON received');
        }
        
        // Procesar los datos del JSON
        $report = $jsonData['state']['reported'];
        if($report['latlng']){
            $latlng = explode(",", $report['latlng']);
            $latitude = $latlng[0];
            $longitude = $latlng[1];
        }
        if ($report['speed']) $speed = $report['speed'];
        if ($report['altitude']) $altitude = $report['altitude'];
        if ($report['angle']) $angle = $report['angle'];
        if ($report['satellites']) $satellites = $report['satellites'];

        // Voltajes y batería
        if ($report["66"]) {
            $externalVoltage = $report["66"]; // en milivoltios
            $battery_percentage = estimateBatteryPercentage($report["66"]);
        }
        if ($report["67"]  && $report["67"] > 0) {
            $internalVoltage = $report["67"];
            $battery_percentage = estimateBatteryPercentage($report["67"]);
        }
        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'speed' => $speed,
            'altitude' => $altitude,
            'angle' => $angle,
            'satellites' => $satellites,
            'externalVoltage' => $externalVoltage,
            'internalVoltage' => $internalVoltage,
            'battery_percentage' => $battery_percentage
        ];
    }
}