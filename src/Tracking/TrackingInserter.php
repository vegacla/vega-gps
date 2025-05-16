<?php
namespace App\Tracking;

use App\Container\DB;
use Throwable;

class TrackingInserter
{
    public static function start(): void
    {
        go(function () {
            $batch = [];
            while (true) {
                try {
                    $item = TrackingChannel::pop();
                    if ($item !== false) {
                        $batch[] = $item;
                    }

                    if (count($batch) >= 100 || ($item === false && count($batch) > 0)) {
                        self::insertBatch($batch);
                        $batch = [];
                    }
                } catch (Throwable $e) {
                    logger('BATCH')->error("Error en batch: " . $e->getMessage());
                }
            }
        });
    }

    protected static function insertBatch(array $rows): void
    {
        $db = DB::instance();

        if (empty($rows)) {
            return;
        }

        $columns = [
            'asset_id',
            'current_location_id',
            'previous_location_id',
            'latitude',
            'longitude',
            'track_time',
            'battery_percentage',
        ];

        $valueLines = [];

        foreach ($rows as $row) {
            $escapedValues = array_map(function ($col) use ($row) {
                return self::pgEscape($row[$col]);
            }, $columns);

            $valueLines[] = '(' . implode(', ', $escapedValues) . ')';
        }

        $sql = sprintf(
            'INSERT INTO tracking_history (%s) VALUES %s',
            implode(', ', $columns),
            implode(', ', $valueLines)
        );

        $db->raw($sql);
    }

    protected static function pgEscape(mixed $value): string
    {
        if (is_null($value)) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? 'TRUE' : 'FALSE';
        }

        if (is_numeric($value)) {
            return $value;
        }

        // Escapa comillas simples y retorna entre comillas
        return "'" . str_replace("'", "''", (string)$value) . "'";
    }
}
