<?php

namespace Tests\Unit;

use App\Models\OnlineOrderSetting;
use App\Services\ServiceArea;
use Carbon\Carbon;
use Tests\TestCase;

class ServiceAreaTest extends TestCase
{
    public function test_it_calculates_distance_between_coordinates()
    {
        $distance = (new ServiceArea())->distanceInKilometers(0, 0, 0, 1);

        $this->assertEqualsWithDelta(111.19, $distance, 0.1);
    }

    public function test_online_ordering_requires_a_valid_service_area_and_open_schedule()
    {
        $settings = new OnlineOrderSetting([
            'enabled' => true,
            'pickup_available' => true,
            'delivery_available' => false,
            'center_latitude' => 28.6139,
            'center_longitude' => 77.2090,
            'service_radius_km' => 10,
            'order_days' => [1],
            'opens_at' => '09:00:00',
            'closes_at' => '17:00:00',
        ]);
        $serviceArea = new ServiceArea();

        $this->assertTrue($serviceArea->orderingIsAvailable(
            $settings,
            Carbon::parse('2026-03-16 12:00:00')
        ));
        $this->assertFalse($serviceArea->orderingIsAvailable(
            $settings,
            Carbon::parse('2026-03-16 18:00:00')
        ));

        $settings->service_radius_km = 0;
        $this->assertFalse($serviceArea->orderingIsAvailable(
            $settings,
            Carbon::parse('2026-03-16 12:00:00')
        ));
    }
}
