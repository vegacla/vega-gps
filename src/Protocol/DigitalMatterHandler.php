<?php
namespace App\Protocol;
use App\Protocol\ProtocolHandler;
use App\Security\AssetValidator;
use App\Security\IMEIValidator;
use App\Service\GeoService;
use App\Tracking\ConnectionContext;
use Exception;

class DigitalMatterHandler extends BaseProtocolHandler implements ProtocolHandler
{
    private const SYNC_CHAR1 = 0x02;
    private const SYNC_CHAR2 = 0x55;
    private const MSG_TYPE_HELLO = 0x00;
    private const MSG_TYPE_HELLO_RESPONSE = 0x01;
    private const MSG_TYPE_DATA_RECORD = 0x04;
    private const MSG_TYPE_COMMIT_REQUEST = 0x05;
    private const MSG_TYPE_COMMIT_RESPONSE = 0x06;
    private const MSG_TYPE_CANNED_REQ1 = 0x14;
    private const MSG_TYPE_CANNED_RESP1 = 0x15;
    private const MSG_TYPE_CANNED_REQ2 = 0x22;
    private const MSG_TYPE_CANNED_RESP2 = 0x23;

    private $context;
    private $imei;

    public function __construct(ConnectionContext $context) {
        $this->context = $context;
    }

    public function handle(string $payload, int $fd): string
    {
        $hex = strtoupper(bin2hex($payload));
        $messageType = ord($payload[2]);

        try{
            if ($messageType === self::MSG_TYPE_HELLO) {
                $serialNumber = unpack('V', substr($payload, 0, 4))[1]; // UInt32LE
                $this->imei = trim(preg_replace('/\0/', '', substr($payload, 4, 16))); // ASCII, sin null bytes
                $iccid = trim(preg_replace('/\0/', '', substr($payload, 20, 21))); // ASCII, sin null bytes
                $productID = ord($payload[41]); // UInt8

                // Imei validation
                if (!IMEIValidator::isValid($this->imei)) {
                    throw new Exception("Invalid IMEI");
                }
                $this->context->imeiValidated = true;

                return $this->createHelloResponse();
            }
            if ($messageType === self::MSG_TYPE_CANNED_REQ1) {
                $this->context->digitalMatterStates['CANNED1_SENT'] = true;
                return $this->sendCannedResponse1();
            }
            if ($messageType === self::MSG_TYPE_CANNED_REQ2) {
                $this->context->digitalMatterStates['CANNED2_SENT'] = true;
                return $this->sendCannedResponse2();
            }
            if ($messageType === self::MSG_TYPE_COMMIT_REQUEST) {
                $this->context->digitalMatterStates['COMMIT_SENT'] = true;
                $this->sendCommitResponse();
            }
            if ($messageType === self::MSG_TYPE_DATA_RECORD){
                $parsedData = $this->parse($payload);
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
                    'latitude' => $parsedData['latitude'],
                    'longitude' => $parsedData['longitude'],
                    "track_time" => date('Y-m-d H:i:s', strtotime("now")),
                    'battery_percentage' => $parsedData['battery_percentage'],
                ];
                $this->save($trackingData);
                */
                $this->context->done = true;
            }
            
            $this->context->done = true;
        } catch (Exception $ex) {
            logger('Teltonika')->error("Error handling Teltonika payload: {$ex->getMessage()}");
        }
        return "";
    }

    private function getSecondsSince2013(): int
    {
        $start = new \DateTime('2013-01-01 00:00:00', new \DateTimeZone('UTC'));
        $now = new \DateTime('now', new \DateTimeZone('UTC'));
        return $now->getTimestamp() - $start->getTimestamp();
    }

    private function createHelloResponse(): string 
    {
        $responseBuffer = str_repeat("\0", 13); // Crear un buffer de 13 bytes inicializado en 0

        $responseBuffer[0] = chr(self::SYNC_CHAR1);
        $responseBuffer[1] = chr(self::SYNC_CHAR2);
        $responseBuffer[2] = chr(self::MSG_TYPE_HELLO_RESPONSE);

        // Escribir el payload length (8 bytes) en formato little-endian
        $responseBuffer[3] = chr(8 & 0xFF);
        $responseBuffer[4] = chr((8 >> 8) & 0xFF);

        // Tiempo UTC en segundos desde 1/1/2013
        $secondsSince2013 = $this->getSecondsSince2013();
        $responseBuffer[5] = chr($secondsSince2013 & 0xFF);
        $responseBuffer[6] = chr(($secondsSince2013 >> 8) & 0xFF);
        $responseBuffer[7] = chr(($secondsSince2013 >> 16) & 0xFF);
        $responseBuffer[8] = chr(($secondsSince2013 >> 24) & 0xFF);

        // Flags (todos en 0)
        $responseBuffer[9] = chr(0);
        $responseBuffer[10] = chr(0);
        $responseBuffer[11] = chr(0);
        $responseBuffer[12] = chr(0);

        return $responseBuffer;
    }

    private function parseAnalogField(string $fieldData): array
    {
        // Log the length of the analog field data
        logger('DigitalMatter')->info("Parsing analog field data, length: " . strlen($fieldData));

        $result = [
            'batteryMillivolts' => 0,
            'batteryPercentage' => 0
        ];

        // Log all analog values for debugging
        $analogValues = [];
        for ($i = 0; $i < strlen($fieldData); $i += 3) {
            if ($i + 2 < strlen($fieldData)) {
                $analogueId = ord($fieldData[$i]);
                $value = unpack('v', substr($fieldData, $i + 1, 2))[1];
                $analogValues[] = ['id' => $analogueId, 'value' => $value];
            }
        }
        logger('DigitalMatter')->debug("All analog values: " . json_encode($analogValues));

        for ($i = 0; $i < strlen($fieldData); $i += 3) {
            if ($i + 2 >= strlen($fieldData)) break; // Prevent out-of-bounds reading

            $analogueId = ord($fieldData[$i]);
            $value = unpack('v', substr($fieldData, $i + 1, 2))[1];

            if ($analogueId === 1) { // Analogue 1 - Internal battery voltage (mV)
                $result['batteryMillivolts'] = $value;
                logger('DigitalMatter')->info("Battery voltage detected: {$value} mV");
            } elseif ($analogueId === 6) { // Analogue 6 - Remaining Battery %
                $result['batteryPercentage'] = $value / 10; // Divide by 10 as per documentation
                logger('DigitalMatter')->info("Battery percentage from device: {$result['batteryPercentage']}%");
            }
        }

        // Estimate battery percentage if voltage is available but percentage is not
        if ($result['batteryMillivolts'] > 0 && $result['batteryPercentage'] === 0) {
            $result['batteryPercentage'] = estimateBatteryPercentage($result['batteryMillivolts']);
            logger('DigitalMatter')->info("Estimated battery percentage from voltage: {$result['batteryPercentage']}%");
        }

        logger('DigitalMatter')->info("Battery data summary: " . json_encode($result));
        return $result;
    }

    private function parse($payload){
        // Procesar registros para encontrar datos GPS
        $offset = 0;
        $latitude = 0;
        $longitude = 0;
        $altitude = 0;
        $speed = 0;
        $heading = 0;
        $timestamp = time();
        $foundGPS = false;
        $battery_millivolts = 0;
        $battery_percentage = 0;

        while ($offset < strlen($payload)) {
            // Verificar si hay suficientes bytes para un encabezado de registro
            if ($offset + 11 > strlen($payload)) break;

            $recordLength = unpack('v', substr($payload, $offset, 2))[1]; // UInt16LE
            $dateTime = unpack('V', substr($payload, $offset + 6, 4))[1]; // UInt32LE

            // Procesar campos de datos
            $fieldOffset = $offset + 11;
            $recordEnd = $offset + $recordLength;

            while ($fieldOffset < $recordEnd) {
                $fieldId = ord($payload[$fieldOffset]);
                $fieldLength = ord($payload[$fieldOffset + 1]);

                // Procesar campo según su ID
                if ($fieldId === 0 && $fieldLength >= 21) { // Campo GPS Data
                    $fieldData = substr($payload, $fieldOffset + 2, $fieldLength);

                    // Extraer coordenadas GPS
                    $latitude = unpack('l', substr($fieldData, 4, 4))[1] / 10000000; // Int32LE
                    $longitude = unpack('l', substr($fieldData, 8, 4))[1] / 10000000; // Int32LE
                    $altitude = unpack('v', substr($fieldData, 12, 2))[1]; // Int16LE
                    $speed = unpack('v', substr($fieldData, 14, 2))[1] / 100; // cm/s a m/s
                    $heading = ord($fieldData[17]) * 2; // deg/2 a grados

                    // Usar el timestamp del GPS
                    $gpsDateTime = unpack('V', substr($fieldData, 0, 4))[1]; // UInt32LE
                    $timestamp = $gpsDateTime + 1356998400; // Convertir segundos desde 2013 a timestamp UNIX

                    $foundGPS = true;
                    break; // Usar el primer campo GPS encontrado
                }

                if ($fieldId === 6) { // FID 6 – Analogue Data
                    $analogResult = $this->parseAnalogField(substr($payload, $fieldOffset + 2, $fieldLength));
                    // Ahora siempre tendremos batteryPercentage y batteryMillivolts (0 si no hay datos)
                    $battery_millivolts = $analogResult['batteryMillivolts'];
                    $battery_percentage = $analogResult['batteryPercentage'];
                }

                $fieldOffset += 2 + $fieldLength;
            }

            if ($foundGPS) break;
            $offset += $recordLength;
        }
        return [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'altitude' => $altitude,
            'speed' => $speed,
            'heading' => $heading,
            'timestamp' => $timestamp,
            'battery_millivolts' => $battery_millivolts,
            'battery_percentage' => $battery_percentage
        ];
    }

    private function sendCannedResponse1(): string
    {
        try {
            // Crear un buffer de 17 bytes inicializado en 0
            $responseBuffer = str_repeat("\0", 17);

            // Asignar los valores de los primeros bytes
            $responseBuffer[0] = chr(self::SYNC_CHAR1);
            $responseBuffer[1] = chr(self::SYNC_CHAR2);
            $responseBuffer[2] = chr(self::MSG_TYPE_CANNED_RESP1);

            // Escribir el payload length (12) en formato little-endian en las posiciones 3 y 4
            $responseBuffer[3] = chr(12 & 0xFF);
            $responseBuffer[4] = chr((12 >> 8) & 0xFF);

            // Los bytes del cuerpo de la respuesta (12 bytes de ceros) ya están inicializados en 0

            logger('DigitalMatter')->info("[DigitalMatterHandler] Respuesta enlatada tipo 1 enviada");
            return $responseBuffer;
        } catch (\Throwable $error) {
            logger('DigitalMatter')->error("[DigitalMatterHandler] Error al enviar respuesta enlatada tipo 1: {$error->getMessage()}");
            return "";
        }
    }

    private function sendCannedResponse2(): string
    {
        try {
            // Crear un buffer de 5 bytes inicializado en 0
            $responseBuffer = str_repeat("\0", 5);

            // Asignar los valores de los primeros bytes
            $responseBuffer[0] = chr(self::SYNC_CHAR1);
            $responseBuffer[1] = chr(self::SYNC_CHAR2);
            $responseBuffer[2] = chr(self::MSG_TYPE_CANNED_RESP2);

            // Escribir el payload length (0) en formato little-endian en las posiciones 3 y 4
            $responseBuffer[3] = chr(0);
            $responseBuffer[4] = chr(0);

            logger('DigitalMatter')->info("[DigitalMatterHandler] Respuesta enlatada tipo 2 enviada");
            return $responseBuffer;
        } catch (\Throwable $error) {
            logger('DigitalMatter')->error("[DigitalMatterHandler] Error al enviar respuesta enlatada tipo 2: {$error->getMessage()}");
            return "";
        }
    }

    private function sendCommitResponse(): string
    {
        try {
            // Crear un buffer de 6 bytes inicializado en 0
            $responseBuffer = str_repeat("\0", 6);

            // Asignar los valores de los primeros bytes
            $responseBuffer[0] = chr(self::SYNC_CHAR1);
            $responseBuffer[1] = chr(self::SYNC_CHAR2);
            $responseBuffer[2] = chr(self::MSG_TYPE_COMMIT_RESPONSE);

            // Escribir el payload length (1) en formato little-endian en las posiciones 3 y 4
            $responseBuffer[3] = chr(1 & 0xFF);
            $responseBuffer[4] = chr((1 >> 8) & 0xFF);

            // Commit OK (0x01) en la posición 5
            $responseBuffer[5] = chr(0x01);

            logger('DigitalMatter')->info("[DigitalMatterHandler] Respuesta COMMIT enviada (OK)");
            return $responseBuffer;
        } catch (\Throwable $error) {
            logger('DigitalMatter')->error("[DigitalMatterHandler] Error al enviar respuesta COMMIT: {$error->getMessage()}");
            return "";
        }
    }
}