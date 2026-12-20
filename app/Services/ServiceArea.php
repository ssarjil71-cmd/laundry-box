<?php

namespace App\Services;

use App\Models\OnlineOrderSetting;
use Carbon\Carbon;

class ServiceArea
{
    public function distanceInKilometers($latitude, $longitude, $centerLatitude, $centerLongitude)
    {
        $earthRadius = 6371;
        $latitudeDelta = deg2rad((float) $latitude - (float) $centerLatitude);
        $longitudeDelta = deg2rad((float) $longitude - (float) $centerLongitude);
        $a = sin($latitudeDelta / 2) * sin($latitudeDelta / 2)
            + cos(deg2rad((float) $centerLatitude))
            * cos(deg2rad((float) $latitude))
            * sin($longitudeDelta / 2)
            * sin($longitudeDelta / 2);
        $a = min(1, max(0, $a));

        return 2 * $earthRadius * atan2(sqrt($a), sqrt(1 - $a));
    }

    public function orderingIsAvailable(OnlineOrderSetting $settings, Carbon $now = null)
    {
        if (!$settings->enabled
            || (!$settings->pickup_available && !$settings->delivery_available)
            || $settings->center_latitude === null
            || $settings->center_longitude === null
            || $settings->service_radius_km === null
            || (float) $settings->service_radius_km <= 0) {
            return false;
        }

        $now = $now ?: Carbon::now();
        $days = $settings->order_days ?: [1, 2, 3, 4, 5, 6, 7];
        if (!in_array((int) $now->dayOfWeekIso, array_map('intval', $days), true)) {
            return false;
        }

        if ($settings->opens_at && $settings->closes_at) {
            $open = Carbon::parse($now->toDateString().' '.$settings->opens_at, $now->timezone);
            $close = Carbon::parse($now->toDateString().' '.$settings->closes_at, $now->timezone);
            if ($now->lt($open) || $now->gt($close)) {
                return false;
            }
        }

        return true;
    }
}
