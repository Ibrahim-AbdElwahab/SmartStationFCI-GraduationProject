<?php

namespace Tests\Unit;

use App\Support\Geo;
use PHPUnit\Framework\TestCase;

class GeoTest extends TestCase
{
    public function test_distance_to_same_point_is_zero(): void
    {
        $this->assertSame(0.0, Geo::haversineKm(30.5850, 31.5050, 30.5850, 31.5050));
    }

    public function test_one_degree_of_latitude_is_about_111_km(): void
    {
        $this->assertEqualsWithDelta(111.19, Geo::haversineKm(30.0, 31.0, 31.0, 31.0), 0.05);
    }

    public function test_distance_is_symmetric(): void
    {
        $this->assertSame(
            Geo::haversineKm(30.5906, 31.4737, 30.5850, 31.5050),
            Geo::haversineKm(30.5850, 31.5050, 30.5906, 31.4737)
        );
    }
}
