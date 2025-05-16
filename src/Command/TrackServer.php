<?php
namespace App\Command;
use App\Protocol\ProtocolFactory;
use App\Container\DB;
use App\Container\RDS;
use App\Tracking\TrackingChannel;
use App\Tracking\TrackingInserter;
use App\Tracking\ConnectionContext;
use App\Tracking\ConnectionManager;

class TrackServer
{
    public function __invoke(): void
    {
        $server = new \Swoole\Server('0.0.0.0', 7000);

        $server->on('WorkerStart', function ($server, $workerId) {
            DB::enableCoroutine();
            RDS::enableCoroutine();
            TrackingChannel::init();
            TrackingInserter::start();
            $this->preloadData();
        });

        $server->on('Receive', function ($server, $fd, $reactorId, $data) {
            // Validar IP de origen
            $ip = $server->getClientInfo($fd)['remote_ip'] ?? '0.0.0.0';
            if (!\App\Security\ConnectionValidator::validate($ip)) {
                $server->close($fd);
                return;
            }
            try {
                $ctx = ConnectionManager::get($fd);
                if (!$ctx) {
                    $ctx = new ConnectionContext();
                    $ctx->handler = ProtocolFactory::fromPayload($data, $ctx); // detecta protocolo por primer paquete
                    $ctx->protocol = get_class($ctx->handler);
                    ConnectionManager::set($fd, $ctx);
                }

                $reply = $ctx->handler->handle($data, $fd);
                if ($reply) {
                    $server->send($fd, $reply);
                }

                // Verificar si la conexión debe cerrarse después de manejar el payload
                if ($ctx->done) {
                    $server->close($fd);
                    logger('TRACKSERVER')->info("[INFO] Connection closed all is done.");
                    return;
                }
            } catch (\Throwable $e) {
                logger('TRACKSERVER')->error("[ERROR] {$e->getMessage()}");
            }
        });

        $server->on('Close', function ($server, $fd) {
            ConnectionManager::forget($fd);
        });

        logger('TRACKSERVER')->info("[INFO] Starting TCP server on port 7000...");
        $server->start();
    }

    private function preloadData(): void
    {
        $db = DB::instance();
        $redis = RDS::instance();

        // Flush Redis
        logger('TRACKSERVER')->info("[INFO] Flushing redis");
        $redis->flushDB();

        // Load geofences
        logger('TRACKSERVER')->info("[INFO] Loading geofences to redis");
        $geofences = $db->table('geofences')->order('name', 'asc')->where('id <> ?', 1)->get();
        foreach ($geofences as $geofence) {
            $id = $geofence['id'];
            if (isset($id)) {
                // Mantener el hash para acceso por ID
                $redis->hSet('geofences', $id, json_encode($geofence));
                // Usar Sorted Set correctamente: solo acepta key, score, member
                // El member debe ser único y aquí usamos el nombre como ordenamiento
                $redis->zAdd('sorted:geofences', 0, $geofence['name'] . ':' . $id);
            }
            $redis->set("geo:fence:$id", $geofence['polygon']);
            $redis->sAdd('geo:fences', $id);
        }

        // Load assets
        logger('TRACKSERVER')->info("[INFO] Loading assets to redis");
        $assets = $db->table('assets')->get();
        foreach ($assets as $asset) {
            if (isset($asset['id'])) {
                $redis->hSet('assets', $asset['id'], json_encode($asset));
                $redis->hSet('asset_geofence_map', $asset['id'], $asset['last_geofence_id']);
            }
        }

        // Load companies
        logger('TRACKSERVER')->info("[INFO] Loading companies to redis");
        $companies = $db->table('companies')->get();
        foreach ($companies as $company) {
            if (isset($company['id'])) {
                $redis->hSet('companies', $company['id'], json_encode($company));
            }
        }

        // Load categories
        logger('TRACKSERVER')->info("[INFO] Loading categories to redis");
        $categories = $db->table('categories')->get();
        foreach ($categories as $category) {
            if (isset($category['id'])) {
                $redis->hSet('categories', $category['id'], json_encode($category));
            }
        }

        // Load users
        logger('TRACKSERVER')->info("[INFO] Loading users to redis");
        $users = $db->table('users')->get();
        foreach ($users as $user) {
            if (isset($user['id'])) {
                $redis->hSet('users', $user['id'], json_encode($user));
            }
        }

        // Load sims
        logger('TRACKSERVER')->info("[INFO] Loading sims to redis");
        $sims = $db->table('sims')->get();
        foreach ($sims as $sim) {
            if (isset($sim['id'])) {
                $redis->hSet('sims', $sim['id'], json_encode($sim));
            }
        }

        // Load devices
        logger('TRACKSERVER')->info("[INFO] Loading devices to redis");
        $devices = $db->table('devices')->get();
        foreach ($devices as $device) {
            if (isset($device['id'])) {
                $redis->hSet('devices', $device['id'], json_encode($device));
            }
            if (!empty($device['number'])) {
                // conjunto de imeis
                $redis->sAdd('valid_imeis', $device['number']);
                // hash de device_id con number
                $redis->hSet('device_number_map', $device['number'], $device['id']);
            }
        }

        // Load aseets devices relation
        logger('TRACKSERVER')->info("[INFO] Loading assets devices relation to redis");
        $assets_devices = $db->table('assets_devices')->get();
        foreach ($assets_devices as $asset_device) {
            if (isset($asset_device['id'])) {
                $redis->hSet('asets_devices', $asset_device['id'], json_encode($asset_device));
                // hash de device_id con asset_id
                $redis->hSet('device_asset_map', $asset_device['device_id'], $asset_device['asset_id']);
            }
        }

        // Crear un conjunto con las relaciones device_id y asset_id en Redis
        logger('TRACKSERVER')->info("[INFO] Cargando relaciones device_id y asset_id en Redis");
        $assets_devices = $db->table('assets_devices')->get();
        foreach ($assets_devices as $asset_device) {
            if (isset($asset_device['device_id'], $asset_device['asset_id']) && is_null($asset_device['end_date'])) {
                $relationKey = $asset_device['device_id'] . ':' . $asset_device['asset_id'];
                $redis->sAdd('device_asset_relations', $relationKey);
            }
        }
    }
}
