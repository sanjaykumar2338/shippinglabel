<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentRateSelectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_select_rate_for_draft_shipment(): void
    {
        $user = User::factory()->create(['is_approved' => true]);

        Customer::factory()->create([
            'user_id' => $user->id,
            'margin_percent' => 25,
        ]);

        $shipment = Shipment::factory()->create([
            'user_id' => $user->id,
            'status' => Shipment::STATUS_DRAFT,
            'raw_rates' => [
                'rate_response' => [
                    'rates' => [
                        [
                            'rate_id' => 'rate_123',
                            'carrier_id' => 'car_123',
                            'service_code' => 'usps_priority_mail',
                            'shipping_amount' => [
                                'amount' => 10.00,
                                'currency' => 'USD',
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $payload = [
            'rate_id' => 'rate_123',
            'carrier_name' => 'USPS',
            'service_code' => 'usps_priority_mail',
            'service_name' => 'USPS Priority Mail',
            'delivery_days' => 3,
            'eta' => now()->addDays(3)->toIso8601String(),
            'currency' => 'USD',
            'base_price' => 10.00,
            'display_price' => 9.99,
            'margin_percent' => 0,
            'raw_rate' => [
                'rate_id' => 'rate_123',
                'carrier_id' => 'car_123',
                'service_code' => 'usps_priority_mail',
                'base_price' => 8.00,
                'display_price' => 8.00,
            ],
        ];

        $this->actingAs($user)
            ->postJson("/api/shipments/{$shipment->id}/select-rate", $payload)
            ->assertSuccessful()
            ->assertJson([
                'shipment_id' => $shipment->id,
                'status' => Shipment::STATUS_PENDING_PAYMENT,
            ]);

        $shipment->refresh();

        $this->assertSame(Shipment::STATUS_PENDING_PAYMENT, $shipment->status);
        $this->assertSame('rate_123', $shipment->selected_rate_id);
        $this->assertSame('USPS', $shipment->selected_rate_carrier);
        $this->assertSame('usps_priority_mail', $shipment->selected_rate_service_code);
        $this->assertSame('USPS Priority Mail', $shipment->selected_rate_service);
        $this->assertSame('USD', $shipment->selected_rate_currency);
        $this->assertEquals(10.00, $shipment->selected_rate_base_amount);
        $this->assertEquals(12.50, $shipment->selected_rate_amount);
        $this->assertEquals(25.0, $shipment->selected_rate_margin_percent);
        $this->assertIsArray($shipment->selected_rate_raw);
    }

    public function test_user_cannot_select_rate_for_other_users_shipment(): void
    {
        $owner = User::factory()->create(['is_approved' => true]);
        $shipment = Shipment::factory()
            ->for($owner)
            ->create([
                'status' => Shipment::STATUS_DRAFT,
            ]);

        $otherUser = User::factory()->create(['is_approved' => true]);

        $this->actingAs($otherUser)
            ->postJson("/api/shipments/{$shipment->id}/select-rate", [
                'carrier_name' => 'USPS',
                'service_code' => 'usps_priority_mail',
                'service_name' => 'USPS Priority Mail',
                'currency' => 'USD',
                'base_price' => 10,
                'display_price' => 12,
                'raw_rate' => [],
            ])
            ->assertStatus(403);
    }
}
