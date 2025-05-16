<?php
namespace App\Protocol;
use App\Protocol\ProtocolHandler;
use App\Security\AssetValidator;
use Exception;
use App\Tracking\ConnectionContext;
use App\Security\IMEIValidator;
use App\Service\GeoService;

class H02Handler extends BaseProtocolHandler implements ProtocolHandler
{
    private $context;

    public function __construct(ConnectionContext $context) {
        $this->context = $context;
    }

    public function handle(string $payload, int $fd): string
    {
        try{
            // Handle H02 protocol payload
            $hex = bin2hex($payload);
            logger('H02')->debug("Handling H02 protocol for fd {$fd}: {$hex}");
            $parsedData = $this->parse($hex);
            $imei = $parsedData['id'];
            // Imei validation
            if (!IMEIValidator::isValid($imei)) {
                throw new Exception("Invalid IMEI");
            }
            $this->context->imeiValidated = true;

            if($this->processData($parsedData, $imei)){
                $this->context->assetAssociated = true;
            }
            /*
            // Asset device validation
            $validator = AssetValidator::validate($imei);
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
            $this->save($trackingData);
            */
            $this->context->done = true;
        }catch(Exception $ex)
        {
            logger('H02')->error("Error handling H02 payload: {$ex->getMessage()}");
            //print_r($this->context);
            return "ERROR";
        }        
        return "OK";
    }

    // Función para obtener los bits de dirección
    private function getDirectionBits(string $hex): int
    {
        $byte22 = substr($hex, 44, 2); // Byte 22 está en posición 44-45
        return hexdec($byte22);
    }

    // Función para convertir coordenadas a grados decimales
    private function convertToDegrees($value, $isLatitude, $directionBits) {
        $degrees = 0;
        $minutes = 0;

        // Calcular grados y minutos según latitud o longitud
        if ($isLatitude) {
            $degrees = floor($value / 1000000); // Latitud: 2 primeros dígitos como grados
            $minutes = ($value % 1000000) / 10000; // Resto como minutos decimales
        } else {
            $degrees = floor($value / 100000); // Longitud: 3 primeros dígitos como grados
            $minutes = ($value % 100000) / 1000; // Resto como minutos decimales
        }

        $decimalDegrees = $degrees + $minutes / 60; // Convertir a grados decimales

        // Interpretar bits de dirección para determinar hemisferio
        $isEastOrNorth = ($directionBits & 0b1000) !== 0; // bit3: 1 para Este (longitud) o Norte (latitud)
        $isLatitudeBit = ($directionBits & 0b0100) !== 0; // bit2: 1 si se trata de latitud (N/S)
        $isValid = ($directionBits & 0b0010) !== 0; // bit1: 1 si el dato es válido (A/V)

        $hemisphere = "";
        if ($isLatitude) {
            $hemisphere = $isEastOrNorth ? "N" : "S"; // Latitud: Norte o Sur
        } else {
            $hemisphere = $isEastOrNorth ? "E" : "W"; // Longitud: Este o Oeste
        }

        // Aplicar signo según el hemisferio
        if ($hemisphere === "S" || $hemisphere === "W") {
            $decimalDegrees *= -1; // Negativo para Sur u Oeste
        }
        return $decimalDegrees;
    }

    // Función para parsear el nivel de batería del GPS
    private function parseGpsBatteryLevel($hexByte) {
        $hex = strtoupper($hexByte);
        if (substr($hex, 0, 1) === 'F') {
            // Nivel crítico de batería (<7%)
            return intval(substr($hex, 1, 1), 16); // e.g. "F5" → 5%
        }
        // Nivel normal (>=7%)
        return intval($hex, 16); // e.g. "64" → 100%
    }

    public function parse(string $payload): array
    {
        if (strlen($payload) < 45) {
            throw new Exception("Not valid data for this protocol.");
        }
        try {
            $hexString = $payload;
            if(substr($hexString, 0, 2) == '16') throw new Exception("Heartbeat will not be processed.");
            if(substr($hexString, 0, 2) != '24') throw new Exception("Not valid head.");
    
            $dirBits = $this->getDirectionBits($payload);

            $data = [
                "head" => substr($hexString, 0, 2),
                "id" => substr($hexString, 2, 10),
                "time" => substr($hexString, 12, 2) . ':' . substr($hexString, 14, 2) . ':' . substr($hexString, 16, 2),
                "date" => substr($hexString, 18, 2) . '-' . substr($hexString, 20, 2) . '-' . substr($hexString, 22, 2),
                "latitude" => $this->convertToDegrees(substr($hexString, 24, 8), true, $dirBits),
                "battery_percentage" => $this->parseGpsBatteryLevel(substr($hexString, 32, 2)),
                "longitude" => $this->convertToDegrees(substr($hexString, 34, 8), false, $dirBits),
                "speedAndDirection" => [
                    "speed" => substr($hexString, 42, 4),
                    "direction" => substr($hexString, 46, 2)
                ],
                "vehicleStatus" => substr($hexString, 48, 8),
                "mileage" => substr($hexString, 56, 8),
                "externalPowerVoltage" => substr($hexString, 64, 4),
                "gpsValidity" => substr($hexString, 68, 4),
                "mcc" => substr($hexString, 72, 4),
                "mnc" => substr($hexString, 76, 2),
                "lac" => substr($hexString, 78, 4),
                "cellId" => substr($hexString, 82, 4),
                "recordNumber" => substr($hexString, 86, 2)
            ];
            return $data;
        } catch (Exception $error) {
            logger('H02')->error("Error parsing payload: {$error->getMessage()}");
            throw $error;
        }
    }
}