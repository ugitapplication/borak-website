<?php

namespace Tests\Unit\Support;

use App\Support\Projects\GoogleMapsCoordinateResolver;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleMapsCoordinateResolverTest extends TestCase
{
    private GoogleMapsCoordinateResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new GoogleMapsCoordinateResolver;
    }

    public function test_it_reads_the_viewport_coordinates_from_a_full_link(): void
    {
        $coordinates = $this->resolver->resolve('https://www.google.com/maps/place/Borak+Mehnur/@23.7937,90.4066,17z/data=!3m1!4b1');

        $this->assertSame(['latitude' => 23.7937, 'longitude' => 90.4066], $coordinates);
    }

    public function test_it_reads_place_data_coordinates(): void
    {
        $coordinates = $this->resolver->resolve('https://www.google.com/maps/place/Somewhere/data=!4m6!3m5!1s0x0:0x0!8m2!3d23.8103!4d90.4125');

        $this->assertSame(['latitude' => 23.8103, 'longitude' => 90.4125], $coordinates);
    }

    public function test_it_reads_a_coordinate_query(): void
    {
        $coordinates = $this->resolver->resolve('https://www.google.com/maps?q=23.7461,90.3742');

        $this->assertSame(['latitude' => 23.7461, 'longitude' => 90.3742], $coordinates);
    }

    public function test_a_link_without_coordinates_resolves_to_null(): void
    {
        Http::fake();

        $this->assertNull($this->resolver->resolve('https://www.google.com/maps/place/Banani,+Dhaka'));
        $this->assertNull($this->resolver->resolve(''));
        $this->assertNull($this->resolver->resolve('not a link'));
    }

    public function test_out_of_range_coordinates_are_rejected(): void
    {
        $this->assertNull($this->resolver->resolve('https://www.google.com/maps/@123.45,190.12,15z'));
    }

    public function test_a_short_link_that_cannot_be_followed_resolves_to_null(): void
    {
        Http::fake(['*' => Http::response('gone', 410)]);

        $this->assertNull($this->resolver->resolve('https://maps.app.goo.gl/abc123'));
    }
}
