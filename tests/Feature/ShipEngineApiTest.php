<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShipEngineApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'shipengine.api_key' => 'test-key',
        ]);
    }

    public function test_unapproved_user_cannot_access_rate_quote(): void
    {
        Http::fake();

        $user = User::factory()->pending()->create();

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->actingAs($user)->postJson('/api/rates/quote', [
            'to_address' => [
                'address1' => '8871 Cypress Mnr Dr',
                'city' => 'Tampa',
                'state' => 'FL',
                'postal_code' => '33647',
                'country_code' => 'US',
            ],
            'package' => [
                'type' => 'custom',
                'weight_lb' => 1,
                'weight_oz' => 0,
                'length_in' => 10,
                'width_in' => 6,
                'height_in' => 4,
            ],
            'rate_options' => [
                'carrier_ids' => ['se-4027060'],
            ],
        ]);

        $response->assertStatus(403);
    }

    public function test_address_validation_returns_normalized_data(): void
    {
        Http::fake([
            'https://api.shipengine.com/v1/addresses/validate' => Http::response([
                [
                    'status' => 'verified',
                    'normalized_address' => [
                        'address_line1' => '8871 Cypress Manor Dr',
                        'address_line2' => '311',
                        'city_locality' => 'Tampa',
                        'state_province' => 'FL',
                        'postal_code' => '33647-1234',
                        'country_code' => 'US',
                    ],
                    'messages' => [],
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['is_approved' => true]);

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->actingAs($user)->postJson('/api/address/validate', [
            'name' => 'John Doe',
            'address1' => '8871 Cypress Mnr Dr',
            'address2' => '311',
            'city' => 'Tampa',
            'state' => 'FL',
            'postal_code' => '33647',
            'country_code' => 'US',
        ]);

        $response->assertOk();
        $response->assertJson([
            'status' => 'verified',
            'normalized' => [
                'address_line1' => '8871 Cypress Manor Dr',
                'address_line2' => '311',
                'city_locality' => 'Tampa',
                'state_province' => 'FL',
                'postal_code' => '33647-1234',
                'country_code' => 'US',
            ],
        ]);

        Http::assertSentCount(1);
    }

    public function test_rate_quote_applies_margin_and_saves_shipment(): void
    {
        Http::fake([
            'https://api.shipengine.com/v1/addresses/validate' => Http::response([
                [
                    'status' => 'verified',
                    'normalized_address' => [
                        'address_line1' => '18311 Cottonwood Dr',
                        'city_locality' => 'Tinley Park',
                        'state_province' => 'IL',
                        'postal_code' => '60487',
                        'country_code' => 'US',
                    ],
                    'messages' => [],
                ],
            ], 200),
            'https://api.shipengine.com/v1/rates/estimate' => Http::response([
                'rate_response' => [
                    'rates' => [
                        [
                            'rate_id' => 'rate_123',
                            'carrier_friendly_name' => 'UPS',
                            'service_code' => 'ups_ground',
                            'service_type' => 'UPS® Ground',
                            'delivery_days' => 3,
                            'estimated_delivery_date' => '2025-11-05T00:00:00Z',
                            'shipping_amount' => [
                                'amount' => 10.00,
                                'currency' => 'USD',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['is_approved' => true]);

        Customer::factory()->create([
            'user_id' => $user->id,
            'margin_percent' => 50,
        ]);

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->actingAs($user)->postJson('/api/rates/quote', [
            'to_address' => [
                'name' => 'Waleed',
                'address1' => '18311 Cottonwood Dr',
                'city' => 'Tinley Park',
                'state' => 'IL',
                'postal_code' => '60487',
                'country_code' => 'US',
            ],
            'package' => [
                'type' => 'custom',
                'weight_lb' => 1,
                'weight_oz' => 8,
                'length_in' => 10,
                'width_in' => 6,
                'height_in' => 4,
            ],
            'insurance' => 0,
            'rate_options' => [
                'carrier_ids' => ['se-4027060'],
            ],
        ]);

        $response->assertOk();
        $this->assertEquals(15.0, $response->json('results.0.display_price'));
        $this->assertEquals(10.0, $response->json('results.0.base_price'));
        $this->assertEquals(50.0, $response->json('results.0.margin_percent'));

        $this->assertDatabaseCount('shipments', 1);

        $shipment = Shipment::first();

        $this->assertEquals('Tinley Park', $shipment->to_city);
        $this->assertEquals(24.0, (float) $shipment->weight_oz);
        $this->assertNotNull($shipment->raw_rates);

        Http::assertSentCount(2);
        Http::assertSent(function ($request) {
            if (! str_ends_with($request->url(), '/v1/rates/estimate')) {
                return true;
            }

            $payload = json_decode($request->body(), true);

            $this->assertIsArray($payload);
            $this->assertArrayHasKey('carrier_ids', $payload);
            $this->assertContains('se-4027060', $payload['carrier_ids']);
            $this->assertArrayHasKey('from_postal_code', $payload);
            $this->assertArrayHasKey('to_city_locality', $payload);
            $this->assertArrayHasKey('weight', $payload);
            $this->assertArrayHasKey('dimensions', $payload);
            $this->assertArrayNotHasKey('shipment', $payload);
            $this->assertEquals('Tinley Park', $payload['to_city_locality']);
            $this->assertEquals('60487', $payload['to_postal_code']);
            $this->assertEquals('US', $payload['to_country_code']);
            $this->assertEquals('US', $payload['from_country_code']);
            $this->assertEquals('pound', $payload['weight']['unit']);
            $this->assertEquals(1.5, $payload['weight']['value']);
            $this->assertEquals(10.0, $payload['dimensions']['length']);
            $this->assertEquals(6.0, $payload['dimensions']['width']);
            $this->assertEquals(4.0, $payload['dimensions']['height']);

            return true;
        });
    }

    public function test_rate_quote_uses_default_margin_when_customer_margin_missing(): void
    {
        Setting::set('default_margin_percent', 12.5);

        Http::fake([
            'https://api.shipengine.com/v1/addresses/validate' => Http::response([
                [
                    'status' => 'verified',
                    'normalized_address' => [
                        'address_line1' => '18311 Cottonwood Dr',
                        'city_locality' => 'Tinley Park',
                        'state_province' => 'IL',
                        'postal_code' => '60487',
                        'country_code' => 'US',
                    ],
                    'messages' => [],
                ],
            ], 200),
            'https://api.shipengine.com/v1/rates/estimate' => Http::response([
                'rate_response' => [
                    'rates' => [
                        [
                            'rate_id' => 'rate_abc',
                            'carrier_friendly_name' => 'UPS',
                            'service_code' => 'ups_ground',
                            'service_type' => 'UPS® Ground',
                            'delivery_days' => 3,
                            'estimated_delivery_date' => '2025-11-05T00:00:00Z',
                            'shipping_amount' => [
                                'amount' => 20.00,
                                'currency' => 'USD',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['is_approved' => true]);

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->actingAs($user)->postJson('/api/rates/quote', [
            'to_address' => [
                'name' => 'Alex',
                'address1' => '18311 Cottonwood Dr',
                'city' => 'Tinley Park',
                'state' => 'IL',
                'postal_code' => '60487',
                'country_code' => 'US',
            ],
            'package' => [
                'type' => 'custom',
                'weight_lb' => 2,
                'weight_oz' => 0,
                'length_in' => 12,
                'width_in' => 8,
                'height_in' => 4,
            ],
            'insurance' => 0,
            'rate_options' => [
                'carrier_ids' => ['se-4027060'],
            ],
        ]);

        $response->assertOk();
        $this->assertEquals(12.5, $response->json('results.0.margin_percent'));
        $this->assertEquals(22.5, $response->json('results.0.display_price'));
    }

    public function test_rate_quote_allows_rates_without_rate_id(): void
    {
        Http::fake([
            'https://api.shipengine.com/v1/addresses/validate' => Http::response([
                [
                    'status' => 'verified',
                    'normalized_address' => [
                        'address_line1' => '18311 Cottonwood Dr',
                        'city_locality' => 'Tinley Park',
                        'state_province' => 'IL',
                        'postal_code' => '60487',
                        'country_code' => 'US',
                    ],
                    'messages' => [],
                ],
            ], 200),
            'https://api.shipengine.com/v1/rates/estimate' => Http::response([
                'rate_response' => [
                    'rates' => [
                        [
                            'rate_id' => null,
                            'carrier_friendly_name' => 'UPS',
                            'service_code' => 'ups_ground',
                            'service_type' => 'UPS® Ground',
                            'delivery_days' => 3,
                            'estimated_delivery_date' => '2025-11-05T00:00:00Z',
                            'shipping_amount' => [
                                'amount' => 20.00,
                                'currency' => 'USD',
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->create(['is_approved' => true]);

        $this->withoutMiddleware(VerifyCsrfToken::class);

        $response = $this->actingAs($user)->postJson('/api/rates/quote', [
            'to_address' => [
                'address1' => '18311 Cottonwood Dr',
                'city' => 'Tinley Park',
                'state' => 'IL',
                'postal_code' => '60487',
                'country_code' => 'US',
            ],
            'package' => [
                'type' => 'custom',
                'weight_lb' => 1,
                'weight_oz' => 0,
                'length_in' => 10,
                'width_in' => 6,
                'height_in' => 4,
            ],
            'rate_options' => [
                'carrier_ids' => ['se-4027060'],
            ],
        ]);

        $response->assertOk();
        $this->assertCount(1, $response->json('results'));
        $this->assertNull($response->json('results.0.rate_id'));
    }
}
