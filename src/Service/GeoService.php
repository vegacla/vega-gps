<?php
namespace App\Service;
use App\Container\RDS;  

class GeoService
{
    public static function getGeofenceByCoordinate(array $point): ?int
    {
        $redis = RDS::instance();
        $ids = $redis->sMembers('geo:fences');

        foreach ($ids as $id) {
            $polygonJson = $redis->get("geo:fence:$id");
            $polygon = json_decode($polygonJson, true);

            if (GeoService::isPointInPolygon($point, $polygon)) {
                return (int)$id;
            }
        }

        return null;
    }

    private static function isPointInPolygon($point, $polygon): bool
    {
        $x = $point[0];
        $y = $point[1];
        $inside = false;

        $n = count($polygon);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = $polygon[$i][0];
            $yi = $polygon[$i][1];
            $xj = $polygon[$j][0];
            $yj = $polygon[$j][1];

            $intersect = (($yi > $y) != ($yj > $y)) &&
                        ($x < ($xj - $xi) * ($y - $yi) / ($yj - $yi) + $xi);
            if ($intersect) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}